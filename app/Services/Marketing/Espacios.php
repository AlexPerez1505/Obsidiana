<?php

namespace App\Services\Marketing;

use App\Models\MkComentario;
use App\Models\MkEspacio;
use App\Models\MkModulo;
use App\Models\MkPublicacion;
use App\Models\Task;
use App\Models\User;
use App\Notifications\EspacioMarketingAviso;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Espacios de trabajo de Marketing: alta de espacios y su gente, módulos,
 * publicaciones (tarea, material, aviso), entregas y su revisión.
 *
 * Cada persona asignada a una tarea recibe su propia fila en `tasks`: así
 * la entrega pasa por Aprobación de flyers, llega a Biblioteca al
 * aprobarse y aparece en el Calendario sin tocar esas pantallas.
 */
class Espacios
{
    /** Archivos que se aceptan en materiales y entregas (en KB). */
    public const MAX_KB = 51200;

    public const MIMES = 'jpg,jpeg,png,gif,webp,svg,pdf,mp4,mov,webm,mp3,wav,zip,rar,psd,ai,eps,doc,docx,xls,xlsx,ppt,pptx,txt,csv';

    // ---------------------------------------------------------------- espacios

    public function guardarEspacio(Request $request, User $quien, ?MkEspacio $espacio = null): MkEspacio
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'in:'.implode(',', MkEspacio::COLORES)],
            'responsables' => ['nullable', 'array'],
            'responsables.*' => ['integer', 'exists:users,id'],
            'miembros' => ['nullable', 'array'],
            'miembros.*' => ['integer', 'exists:users,id'],
        ]);

        return DB::transaction(function () use ($data, $quien, $espacio) {
            $nuevo = $espacio === null;
            $espacio ??= new MkEspacio(['created_by' => $quien->id]);
            $espacio->fill([
                'nombre' => $data['nombre'],
                'descripcion' => $data['descripcion'] ?? null,
                'color' => $data['color'] ?? $espacio->color ?? MkEspacio::COLORES[0],
            ])->save();

            if ($nuevo || array_key_exists('responsables', $data) || array_key_exists('miembros', $data)) {
                $responsables = collect($data['responsables'] ?? [])->map('intval');
                if ($nuevo) {
                    $responsables->push($quien->id);
                }
                $this->ponerPersonas($espacio, $responsables->unique(), collect($data['miembros'] ?? [])->map('intval'));
            }

            return $espacio;
        });
    }

    /** Reemplaza la gente del espacio. Quien es responsable no se repite como miembro. */
    public function ponerPersonas(MkEspacio $espacio, Collection $responsables, Collection $miembros): void
    {
        $sync = [];
        foreach ($miembros->unique() as $id) {
            $sync[$id] = ['rol' => 'miembro'];
        }
        foreach ($responsables->unique() as $id) {
            $sync[$id] = ['rol' => 'responsable'];
        }
        $espacio->personas()->sync($sync);
        $espacio->unsetRelation('personas');
    }

    public function archivar(MkEspacio $espacio, bool $archivar): void
    {
        $espacio->update(['archivado' => $archivar]);
    }

    // ---------------------------------------------------------------- módulos

    public function crearModulo(MkEspacio $espacio, string $nombre): MkModulo
    {
        return $espacio->modulos()->create([
            'nombre' => trim($nombre),
            'orden' => (int) $espacio->modulos()->max('orden') + 1,
        ]);
    }

    /** Sube o baja un módulo un lugar. */
    public function moverModulo(MkModulo $modulo, int $direccion): void
    {
        $lista = $modulo->espacio->modulos()->get()->values();
        $i = $lista->search(fn ($m) => $m->id === $modulo->id);
        $j = $i + ($direccion < 0 ? -1 : 1);
        if ($i === false || ! isset($lista[$j])) {
            return;
        }
        $orden = $lista->pluck('id')->all();
        [$orden[$i], $orden[$j]] = [$orden[$j], $orden[$i]];
        foreach ($orden as $pos => $id) {
            MkModulo::whereKey($id)->update(['orden' => $pos + 1]);
        }
    }

    // ----------------------------------------------------------- publicaciones

    /**
     * Publica una tarea, un material o un aviso. La tarea se asigna a las
     * personas elegidas (o a todos los miembros) y a cada una le llega aviso.
     */
    public function publicar(MkEspacio $espacio, Request $request, User $quien, ?MkPublicacion $pub = null): MkPublicacion
    {
        $tipo = $pub?->tipo ?? $request->input('tipo');
        $data = $request->validate([
            'tipo' => $pub ? ['nullable'] : ['required', 'in:tarea,material,aviso'],
            'titulo' => [$tipo === 'aviso' ? 'nullable' : 'required', 'nullable', 'string', 'max:255'],
            'instrucciones' => [$tipo === 'aviso' ? 'required' : 'nullable', 'nullable', 'string', 'max:20000'],
            'modulo_id' => ['nullable', 'integer'],
            'vence_fecha' => ['nullable', 'date'],
            'vence_hora' => ['nullable', 'date_format:H:i'],
            'categoria' => ['nullable', 'string', 'max:120'],
            'plataformas' => ['nullable', 'array'],
            'plataformas.*' => ['string', 'max:60'],
            'prioridad' => ['nullable', 'in:baja,media,alta'],
            'revisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'asignar' => ['nullable', 'in:todos,elegir'],
            'asignados' => ['nullable', 'array'],
            'asignados.*' => ['integer'],
            'enlaces' => ['nullable', 'array'],
            'enlaces.*' => ['nullable', 'url', 'max:2000'],
            'archivos' => ['nullable', 'array'],
            'archivos.*' => ['file', 'max:'.self::MAX_KB, 'mimes:'.self::MIMES],
            'quitar_adjuntos' => ['nullable', 'array'],
        ], [
            'titulo.required' => 'Ponle un título.',
            'instrucciones.required' => 'Escribe el aviso.',
            'archivos.*.max' => 'Cada archivo puede pesar hasta 50 MB.',
            'archivos.*.mimes' => 'Ese tipo de archivo no se acepta.',
        ]);

        $modulo = filled($data['modulo_id'] ?? null) ? $espacio->modulos()->whereKey($data['modulo_id'])->first() : null;
        $vence = null;
        if ($tipo === 'tarea' && filled($data['vence_fecha'] ?? null)) {
            $vence = \Carbon\Carbon::parse($data['vence_fecha'].' '.($data['vence_hora'] ?? '23:59'));
        }

        // Personas a las que se asigna (solo tareas): miembros del espacio.
        $miembros = $espacio->miembros()->pluck('users.id');
        $asignados = collect();
        if ($tipo === 'tarea') {
            $asignados = ($data['asignar'] ?? 'todos') === 'todos'
                ? $miembros
                : collect($data['asignados'] ?? [])->map('intval')->intersect($espacio->personas()->pluck('users.id'));
            if (! $pub && $asignados->isEmpty()) {
                throw ValidationException::withMessages(['asignados' => $miembros->isEmpty()
                    ? 'Este espacio todavía no tiene miembros: agrégalos en Personas.'
                    : 'Elige al menos a una persona.']);
            }
        }

        return DB::transaction(function () use ($espacio, $data, $quien, $pub, $tipo, $modulo, $vence, $asignados, $request) {
            $adjuntos = collect($pub?->adjuntos ?? []);
            foreach ($data['quitar_adjuntos'] ?? [] as $i) {
                $a = $adjuntos->get((int) $i);
                if (($a['tipo'] ?? '') === 'archivo') {
                    Storage::disk('public')->delete($a['ruta']);
                }
                $adjuntos->forget((int) $i);
            }
            $adjuntos = $adjuntos->values()
                ->merge($this->guardarArchivos($request->file('archivos', []), 'marketing/espacios/'.$espacio->id))
                ->merge(collect($data['enlaces'] ?? [])->filter()->map(fn ($u) => ['tipo' => 'enlace', 'url' => $u, 'nombre' => $this->nombreDeEnlace($u)]))
                ->values()->all();

            $nueva = $pub === null;
            $pub ??= new MkPublicacion(['espacio_id' => $espacio->id, 'tipo' => $tipo, 'created_by' => $quien->id]);
            $pub->fill([
                'titulo' => $data['titulo'] ?? null,
                'instrucciones' => $data['instrucciones'] ?? null,
                'modulo_id' => $tipo === 'aviso' ? null : $modulo?->id,
                'adjuntos' => $adjuntos ?: null,
                'vence_en' => $vence,
                'categoria' => $data['categoria'] ?? null,
                'plataformas' => $data['plataformas'] ?? null,
                'prioridad' => $data['prioridad'] ?? 'media',
                'revisor_id' => $data['revisor_id'] ?? ($pub->revisor_id ?: $quien->id),
            ]);
            if ($nueva) {
                $pub->orden = (int) MkPublicacion::where('espacio_id', $espacio->id)->max('orden') + 1;
            }
            $pub->save();

            if ($tipo === 'tarea') {
                $this->sincronizarEntregas($pub, $asignados, $quien, $nueva || ($data['asignar'] ?? null) !== null);
            }

            if ($nueva) {
                $this->avisarPublicacion($pub, $quien, $asignados);
            }

            return $pub;
        });
    }

    /**
     * Una entrega por persona asignada. Al editar: a quien se agrega le nace
     * su entrega; a quien se quita se le borra solo si no ha entregado nada.
     * Lo demás (título, fecha) se copia a todas las entregas.
     */
    private function sincronizarEntregas(MkPublicacion $pub, Collection $asignados, User $quien, bool $reasignar): void
    {
        $actuales = $pub->entregas()->get()->keyBy('user_id');
        $base = [
            'espacio_id' => $pub->espacio_id,
            'title' => $pub->titulo,
            'description' => $pub->instrucciones,
            'due_date' => $pub->vence_en?->toDateString(),
            'priority' => $pub->prioridad,
            'category' => $pub->categoria,
            'platform' => $pub->plataformas,
            'reviewer_id' => $pub->revisor_id,
        ];

        foreach ($actuales as $t) {
            $t->update($base);
        }
        if (! $reasignar) {
            return;
        }

        foreach ($asignados->diff($actuales->keys()) as $uid) {
            $pub->entregas()->create($base + [
                'user_id' => $uid, 'status' => 'pendiente', 'progress' => 0, 'created_by' => $quien->id,
            ]);
        }
        foreach ($actuales->except($asignados->all()) as $t) {
            if ($t->entregado_at === null && $t->status !== 'completada') {
                $t->delete();
            }
        }
    }

    public function borrarPublicacion(MkPublicacion $pub): void
    {
        DB::transaction(function () use ($pub) {
            foreach ($pub->entregas as $t) {
                foreach ($t->entrega_archivos ?? [] as $a) {
                    Storage::disk('public')->delete($a['ruta'] ?? '');
                }
            }
            foreach ($pub->adjuntos ?? [] as $a) {
                if (($a['tipo'] ?? '') === 'archivo') {
                    Storage::disk('public')->delete($a['ruta']);
                }
            }
            $pub->delete();
        });
    }

    // -------------------------------------------------------------- comentarios

    public function comentar(?MkPublicacion $pub, ?Task $task, User $quien, string $texto): MkComentario
    {
        $c = MkComentario::create([
            'publicacion_id' => $pub?->id, 'task_id' => $task?->id, 'user_id' => $quien->id, 'texto' => trim($texto),
        ]);

        // Un comentario privado le llega al otro lado de la entrega.
        if ($task) {
            $pub = $task->publicacion;
            $para = (int) $task->user_id === (int) $quien->id
                ? $this->revisores($task)
                : collect([$task->user])->filter();
            $this->avisar($para->reject(fn ($u) => $u->id === $quien->id), $quien->name.' te escribió sobre «'.$task->title.'»',
                \Illuminate\Support\Str::limit($c->texto, 160), $this->urlEntrega($task, $quien));
        }

        return $c;
    }

    // ----------------------------------------------------------------- entregas

    /** Agrega archivos y enlace a la entrega sin entregarla todavía. */
    public function adjuntarAEntrega(Task $task, Request $request): void
    {
        $data = $request->validate([
            'archivos' => ['nullable', 'array'],
            'archivos.*' => ['file', 'max:'.self::MAX_KB, 'mimes:'.self::MIMES],
            'enlace' => ['nullable', 'url', 'max:2000'],
        ], ['archivos.*.max' => 'Cada archivo puede pesar hasta 50 MB.', 'archivos.*.mimes' => 'Ese tipo de archivo no se acepta.']);

        $archivos = collect($task->entrega_archivos ?? [])
            ->merge($this->guardarArchivos($request->file('archivos', []), 'marketing/entregas/'.$task->id))
            ->values()->all();

        $task->update([
            'entrega_archivos' => $archivos ?: null,
            'delivery_link' => $data['enlace'] ?? $task->delivery_link,
            'status' => $task->status === 'pendiente' && blank($task->rejection_comment) ? 'en_proceso' : $task->status,
        ]);
    }

    public function quitarArchivo(Task $task, int $i): void
    {
        $archivos = collect($task->entrega_archivos ?? []);
        if ($a = $archivos->get($i)) {
            Storage::disk('public')->delete($a['ruta'] ?? '');
        }
        $task->update(['entrega_archivos' => $archivos->forget($i)->values()->all() ?: null]);
    }

    /** Entregar: pasa a revisión (y a Aprobación de flyers). */
    public function entregar(Task $task, User $quien): void
    {
        if (empty($task->entrega_archivos) && blank($task->delivery_link)) {
            throw ValidationException::withMessages(['entrega' => 'Agrega al menos un archivo o un enlace antes de entregar.']);
        }

        $imagen = collect($task->entrega_archivos ?? [])->first(fn ($a) => str_starts_with($a['mime'] ?? '', 'image/'));
        $task->update([
            'status' => 'revision',
            'entregado_at' => now(),
            'review_date' => now()->toDateString(),
            'project_image' => $imagen['ruta'] ?? $task->project_image,
            'progress' => max((int) $task->progress, 90),
        ]);

        $tarde = $task->atrasada() || ($task->publicacion?->vence_en && now()->gt($task->publicacion->vence_en));
        $this->avisar($this->revisores($task), $quien->name.' entregó «'.$task->title.'»'.($tarde ? ' (tarde)' : ''),
            'Revisa la entrega para aprobarla o devolverla con correcciones.', $this->urlEntrega($task, null), 'Revisar entrega');
    }

    /** Anular la entrega para corregir algo antes de que la revisen. */
    public function anularEntrega(Task $task): void
    {
        if ($task->status !== 'revision') {
            throw ValidationException::withMessages(['entrega' => 'Solo se puede anular una entrega que aún no se revisa.']);
        }
        $task->update(['status' => 'en_proceso', 'entregado_at' => null]);
    }

    public function aprobar(Task $task, User $quien): void
    {
        $task->update(['status' => 'completada', 'rejection_comment' => null, 'progress' => 100]);
        $this->avisar(collect([$task->user])->filter(), 'Aprobaron «'.$task->title.'»',
            $quien->name.' aprobó tu entrega.', $this->urlEntrega($task, $task->user));
    }

    public function devolver(Task $task, User $quien, string $comentario): void
    {
        $task->update(['status' => 'pendiente', 'rejection_comment' => trim($comentario), 'entregado_at' => null]);
        MkComentario::create(['task_id' => $task->id, 'user_id' => $quien->id, 'texto' => 'Correcciones: '.trim($comentario)]);
        $this->avisar(collect([$task->user])->filter(), 'Te devolvieron «'.$task->title.'» con correcciones',
            \Illuminate\Support\Str::limit(trim($comentario), 200), $this->urlEntrega($task, $task->user), 'Ver correcciones');
    }

    // ---------------------------------------------------------------- consultas

    /** Pendientes de una persona en todos sus espacios (como «Tareas pendientes»). */
    public function pendientesDe(User $u): Collection
    {
        return Task::with('publicacion', 'espacio')
            ->where('user_id', $u->id)->whereNotNull('publicacion_id')
            ->whereHas('espacio', fn ($q) => $q->where('archivado', false))
            ->orderByRaw('due_date IS NULL')->orderBy('due_date')->orderByDesc('id')
            ->get();
    }

    /** Lo que tengo que revisar (entregado y en revisión) en espacios que gestiono. */
    public function porRevisar(User $u): Collection
    {
        return Task::with('publicacion', 'espacio', 'user')->where('status', 'revision')
            ->whereNotNull('publicacion_id')
            ->when(! $u->can('marketing.aprobar'), fn ($q) => $q->where(fn ($w) => $w->where('reviewer_id', $u->id)
                ->orWhereHas('espacio', fn ($e) => $e->where('created_by', $u->id)
                    ->orWhereHas('responsables', fn ($r) => $r->where('users.id', $u->id)))))
            ->orderBy('entregado_at')->get();
    }

    // ----------------------------------------------------------------- internos

    /** @param  array<UploadedFile>|UploadedFile|null  $archivos */
    private function guardarArchivos($archivos, string $carpeta): array
    {
        return collect(is_array($archivos) ? $archivos : [$archivos])->filter()->map(fn (UploadedFile $f) => [
            'tipo' => 'archivo',
            'ruta' => $f->store($carpeta, 'public'),
            'nombre' => $f->getClientOriginalName(),
            'mime' => $f->getMimeType(),
            'peso' => $f->getSize(),
        ])->values()->all();
    }

    private function nombreDeEnlace(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?: $url;
        $host = preg_replace('/^www\./', '', $host);

        return match (true) {
            str_contains($host, 'canva') => 'Canva',
            str_contains($host, 'drive.google') || str_contains($host, 'docs.google') => 'Google Drive',
            str_contains($host, 'youtube') || str_contains($host, 'youtu.be') => 'YouTube',
            str_contains($host, 'figma') => 'Figma',
            default => $host,
        };
    }

    private function revisores(Task $task): Collection
    {
        $espacio = $task->espacio;
        $ids = collect([$task->reviewer_id])->merge($espacio?->responsables()->pluck('users.id') ?? [])->filter()->unique();

        return User::whereIn('id', $ids)->get();
    }

    private function avisarPublicacion(MkPublicacion $pub, User $quien, Collection $asignados): void
    {
        $espacio = $pub->espacio;
        $url = route('marketing.espacios.publicacion', [$espacio, $pub]);
        if ($pub->tipo === 'tarea') {
            $vence = $pub->vence_en ? ' · entrega '.$pub->vence_en->translatedFormat('j M, H:i') : '';
            $this->avisar(User::whereIn('id', $asignados)->get()->reject(fn ($u) => $u->id === $quien->id),
                'Tarea nueva en '.$espacio->nombre.': '.$pub->titulo, $quien->name.' te asignó «'.$pub->titulo.'»'.$vence.'.', $url, 'Ver la tarea');

            return;
        }
        $titulo = $pub->tipo === 'aviso' ? 'Aviso en '.$espacio->nombre : 'Material nuevo en '.$espacio->nombre.': '.$pub->titulo;
        $texto = $pub->tipo === 'aviso' ? \Illuminate\Support\Str::limit($pub->instrucciones, 200) : $quien->name.' publicó «'.$pub->titulo.'».';
        $this->avisar($espacio->personas()->get()->reject(fn ($u) => $u->id === $quien->id), $titulo, $texto, $url);
    }

    private function urlEntrega(Task $task, ?User $para): string
    {
        $pub = $task->publicacion;

        return route('marketing.espacios.publicacion', [$task->espacio_id, $pub]).($para && (int) $para->id === (int) $task->user_id ? '' : '?entrega='.$task->id);
    }

    private function avisar(Collection $usuarios, string $titulo, string $texto, string $url, string $boton = 'Abrir'): void
    {
        if ($usuarios->isEmpty()) {
            return;
        }
        try {
            Notification::send($usuarios, new EspacioMarketingAviso($titulo, $texto, $url, $boton));
        } catch (\Throwable $e) {
            report($e); // Un correo que falla no detiene el trabajo.
        }
    }
}
