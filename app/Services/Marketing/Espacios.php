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
            'tema' => ['nullable', 'in:'.implode(',', array_keys(MkEspacio::TEMAS))],
            'portada' => ['nullable', 'image', 'max:8192'],
            'quitar_portada' => ['nullable', 'boolean'],
            'codigo_activo' => ['nullable', 'boolean'],
            'nuevo_codigo' => ['nullable', 'boolean'],
            'responsables' => ['nullable', 'array'],
            'responsables.*' => ['integer', 'exists:users,id'],
            'miembros' => ['nullable', 'array'],
            'miembros.*' => ['integer', 'exists:users,id'],
        ], ['portada.image' => 'La portada debe ser una imagen.', 'portada.max' => 'La portada puede pesar hasta 8 MB.']);

        return DB::transaction(function () use ($data, $quien, $espacio, $request) {
            $nuevo = $espacio === null;
            $espacio ??= new MkEspacio(['created_by' => $quien->id]);
            $espacio->fill([
                'nombre' => $data['nombre'],
                'descripcion' => $data['descripcion'] ?? null,
                'color' => $data['color'] ?? $espacio->color ?? MkEspacio::COLORES[0],
                'tema' => $data['tema'] ?? $espacio->tema ?? 'general',
            ]);
            if (! $nuevo && $request->has('codigo_activo_enviado')) {
                $espacio->codigo_activo = (bool) ($data['codigo_activo'] ?? false);
            }
            if (! empty($data['nuevo_codigo'])) {
                $espacio->codigo = MkEspacio::nuevoCodigo();
            }
            if (! empty($data['quitar_portada']) || $request->hasFile('portada')) {
                if ($espacio->portada) {
                    Storage::disk('public')->delete($espacio->portada);
                }
                $espacio->portada = $request->hasFile('portada') ? $request->file('portada')->store('marketing/portadas', 'public') : null;
            }
            $espacio->save();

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

    /** Unirse con el código del espacio (como el código de clase). Entra como miembro. */
    public function unirse(string $codigo, User $quien): MkEspacio
    {
        $espacio = MkEspacio::where('codigo', strtolower(trim($codigo)))->where('archivado', false)->first();
        if (! $espacio || ! $espacio->codigo_activo) {
            throw ValidationException::withMessages(['codigo' => 'Ese código no existe o el espacio ya no acepta personas con código.']);
        }
        if (! $espacio->personas()->where('users.id', $quien->id)->exists()) {
            $espacio->personas()->attach($quien->id, ['rol' => 'miembro']);
            $this->avisar($espacio->responsables()->get(), $quien->name.' se unió a '.$espacio->nombre,
                'Entró con el código del espacio como miembro.', route('marketing.espacios.show', [$espacio, 'tab' => 'personas']), 'Ver personas', $espacio);
        }

        return $espacio;
    }

    /** Silenciar: la persona deja de recibir avisos de este espacio (sigue viendo todo). */
    public function silenciar(MkEspacio $espacio, User $quien, bool $silenciar): void
    {
        $espacio->personas()->updateExistingPivot($quien->id, ['silenciado' => $silenciar]);
    }

    /** Ver a alguien solo como miembro: quitarlo del espacio (sus entregas se quedan). */
    public function quitarPersona(MkEspacio $espacio, int $userId): void
    {
        if ($espacio->responsables()->count() <= 1 && $espacio->responsables()->where('users.id', $userId)->exists()) {
            throw ValidationException::withMessages(['personas' => 'El espacio necesita al menos un responsable.']);
        }
        $espacio->personas()->detach($userId);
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
     * Crea o edita una tarea, pregunta, material o aviso.
     *
     * accion = publicar (sale ya), programar (sale sola en la fecha) o
     * borrador (solo lo ven los responsables). La tarea/pregunta se asigna a
     * todos los miembros o a las personas elegidas; las entregas nacen al
     * publicarse y a cada persona le llega aviso.
     */
    public function publicar(MkEspacio $espacio, Request $request, User $quien, ?MkPublicacion $pub = null): MkPublicacion
    {
        $tipo = $pub?->tipo ?? $request->input('tipo');
        $data = $request->validate([
            'tipo' => $pub ? ['nullable'] : ['required', 'in:tarea,pregunta,material,aviso'],
            'accion' => ['nullable', 'in:publicar,programar,borrador'],
            'publicar_fecha' => ['nullable', 'required_if:accion,programar', 'date'],
            'publicar_hora' => ['nullable', 'date_format:H:i'],
            'titulo' => [$tipo === 'aviso' ? 'nullable' : 'required', 'nullable', 'string', 'max:255'],
            'instrucciones' => [$tipo === 'aviso' ? 'required' : 'nullable', 'nullable', 'string', 'max:20000'],
            'modulo_id' => ['nullable', 'integer'],
            'vence_fecha' => ['nullable', 'date'],
            'vence_hora' => ['nullable', 'date_format:H:i'],
            'puntos' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'pregunta_tipo' => [$tipo === 'pregunta' ? 'required' : 'nullable', 'nullable', 'in:corta,opciones'],
            'opciones' => ['nullable', 'array'],
            'opciones.*' => ['nullable', 'string', 'max:255'],
            'ver_respuestas' => ['nullable', 'boolean'],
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
            'copiar_de' => ['nullable', 'integer'],
            'copiar_adjuntos' => ['nullable', 'array'],
        ], [
            'titulo.required' => $tipo === 'pregunta' ? 'Escribe la pregunta.' : 'Ponle un título.',
            'instrucciones.required' => 'Escribe el aviso.',
            'publicar_fecha.required_if' => 'Elige cuándo se publica.',
            'pregunta_tipo.required' => 'Elige si se responde con texto o con opciones.',
            'archivos.*.max' => 'Cada archivo puede pesar hasta 50 MB.',
            'archivos.*.mimes' => 'Ese tipo de archivo no se acepta.',
        ]);

        $asignable = in_array($tipo, ['tarea', 'pregunta'], true);
        $modulo = filled($data['modulo_id'] ?? null) ? $espacio->modulos()->whereKey($data['modulo_id'])->first() : null;
        $vence = null;
        if ($asignable && filled($data['vence_fecha'] ?? null)) {
            $vence = \Carbon\Carbon::parse($data['vence_fecha'].' '.($data['vence_hora'] ?? '23:59'));
        }

        // Estado: lo ya publicado se queda publicado; lo demás sigue la acción elegida.
        $accion = $data['accion'] ?? 'publicar';
        $estado = $pub?->publicada() ? 'publicada' : match ($accion) {
            'borrador' => 'borrador', 'programar' => 'programada', default => 'publicada',
        };
        $publicarEn = null;
        if ($estado === 'programada') {
            $publicarEn = \Carbon\Carbon::parse($data['publicar_fecha'].' '.($data['publicar_hora'] ?? '08:00'));
            if ($publicarEn->isPast()) {
                throw ValidationException::withMessages(['publicar_fecha' => 'La fecha para publicar ya pasó: elige una futura o publícala ya.']);
            }
        }

        $opciones = null;
        if ($tipo === 'pregunta' && ($data['pregunta_tipo'] ?? null) === 'opciones') {
            $opciones = collect($data['opciones'] ?? [])->map(fn ($o) => trim((string) $o))->filter()->unique()->values()->all();
            if (count($opciones) < 2) {
                throw ValidationException::withMessages(['opciones' => 'Escribe al menos dos opciones.']);
            }
        }

        // A quién se asigna: null = todos los miembros (también los que se unan después de publicarla en borrador).
        $intencion = null;
        if ($asignable) {
            $intencion = ($data['asignar'] ?? ($pub && $pub->asignados !== null ? 'elegir' : 'todos')) === 'todos'
                ? null
                : collect($data['asignados'] ?? $pub?->asignados ?? [])->map('intval')->values()->all();
            if ($estado !== 'borrador' && $this->asignadosDe($espacio, $intencion)->isEmpty()) {
                throw ValidationException::withMessages(['asignados' => $espacio->miembros()->doesntExist() && $intencion === null
                    ? 'Este espacio todavía no tiene miembros: agrégalos en Personas o elige a alguien.'
                    : 'Elige al menos a una persona.']);
            }
        }

        // Reutilizar: la publicación de origen debe ser de un espacio que esta persona gestione.
        $origen = null;
        if (filled($data['copiar_de'] ?? null)) {
            $origen = MkPublicacion::with('espacio.personas')->find($data['copiar_de']);
            if (! $origen || ! $origen->espacio?->gestiona($quien)) {
                $origen = null;
            }
        }

        return DB::transaction(function () use ($espacio, $data, $quien, $pub, $tipo, $asignable, $modulo, $vence, $estado, $publicarEn, $opciones, $intencion, $origen, $request) {
            $adjuntos = collect($pub?->adjuntos ?? []);
            foreach ($data['quitar_adjuntos'] ?? [] as $i) {
                $a = $adjuntos->get((int) $i);
                if (($a['tipo'] ?? '') === 'archivo') {
                    Storage::disk('public')->delete($a['ruta']);
                }
                $adjuntos->forget((int) $i);
            }
            $adjuntos = $adjuntos->values()
                ->merge($origen ? $this->copiarAdjuntos($origen, $data['copiar_adjuntos'] ?? [], $espacio) : [])
                ->merge($this->guardarArchivos($request->file('archivos', []), 'marketing/espacios/'.$espacio->id))
                ->merge(collect($data['enlaces'] ?? [])->filter()->map(fn ($u) => ['tipo' => 'enlace', 'url' => $u, 'nombre' => $this->nombreDeEnlace($u)]))
                ->values()->all();

            $nueva = $pub === null;
            $antes = $pub?->estado;
            $pub ??= new MkPublicacion(['espacio_id' => $espacio->id, 'tipo' => $tipo, 'created_by' => $quien->id]);
            $pub->fill([
                'estado' => $estado,
                'publicar_en' => $publicarEn,
                'titulo' => $data['titulo'] ?? null,
                'instrucciones' => $data['instrucciones'] ?? null,
                'modulo_id' => $tipo === 'aviso' ? null : $modulo?->id,
                'adjuntos' => $adjuntos ?: null,
                'vence_en' => $vence,
                'puntos' => $asignable ? ($data['puntos'] ?? null) : null,
                'pregunta_tipo' => $tipo === 'pregunta' ? $data['pregunta_tipo'] : null,
                'opciones' => $opciones,
                'ver_respuestas' => $tipo === 'pregunta' && ! empty($data['ver_respuestas']),
                'categoria' => $tipo === 'pregunta' ? 'Pregunta' : ($data['categoria'] ?? null),
                'plataformas' => $tipo === 'tarea' ? ($data['plataformas'] ?? null) : null,
                'prioridad' => $data['prioridad'] ?? 'media',
                'revisor_id' => $data['revisor_id'] ?? ($pub->revisor_id ?: $quien->id),
                'asignados' => $intencion,
            ]);
            if ($nueva) {
                $pub->orden = (int) MkPublicacion::where('espacio_id', $espacio->id)->max('orden') + 1;
            }
            // Lo que sale de borrador o programado aparece en el tablón como recién publicado.
            if (! $nueva && $antes !== 'publicada' && $estado === 'publicada') {
                $pub->created_at = now();
            }
            $pub->save();

            if ($estado === 'publicada') {
                $asignados = $asignable ? $this->asignadosDe($espacio, $intencion) : collect();
                if ($asignable) {
                    $this->sincronizarEntregas($pub, $asignados, $quien, true);
                }
                if ($nueva || $antes !== 'publicada') {
                    $this->avisarPublicacion($pub, $quien, $asignados);
                }
            }

            return $pub;
        });
    }

    /** Publica ya un borrador o algo programado (también lo usa el aviso automático). */
    public function publicarAhora(MkPublicacion $pub, User $quien): void
    {
        if ($pub->publicada()) {
            return;
        }
        $espacio = $pub->espacio;
        $asignados = $pub->asignable() ? $this->asignadosDe($espacio, $pub->asignados) : collect();
        if ($pub->asignable() && $asignados->isEmpty()) {
            throw ValidationException::withMessages(['asignados' => 'No hay a quién asignarla: agrega miembros o edítala y elige personas.']);
        }

        DB::transaction(function () use ($pub, $quien, $asignados) {
            $pub->forceFill(['estado' => 'publicada', 'publicar_en' => null, 'created_at' => now()])->save();
            if ($pub->asignable()) {
                $this->sincronizarEntregas($pub, $asignados, $quien, true);
            }
            $this->avisarPublicacion($pub, $quien, $asignados);
        });
    }

    /**
     * Lo programado cuya hora ya llegó se publica. No hay tarea programada en
     * el servidor: se revisa cada vez que alguien abre los espacios.
     */
    public function publicarProgramadas(): void
    {
        MkPublicacion::with('espacio', 'autor')->where('estado', 'programada')->where('publicar_en', '<=', now())
            ->get()->each(function (MkPublicacion $p) {
                try {
                    $this->publicarAhora($p, $p->autor ?? User::find($p->created_by) ?? new User(['name' => 'Marketing']));
                } catch (ValidationException) {
                    // Sin a quién asignarla: pasa a borrador para que el responsable la revise.
                    $p->forceFill(['estado' => 'borrador', 'publicar_en' => null])->save();
                } catch (\Throwable $e) {
                    report($e);
                }
            });
    }

    /** Personas a las que se asigna: null = todos los miembros; si no, las elegidas que sigan en el espacio. */
    private function asignadosDe(MkEspacio $espacio, ?array $intencion): Collection
    {
        return $intencion === null
            ? $espacio->miembros()->pluck('users.id')
            : collect($intencion)->map('intval')->intersect($espacio->personas()->pluck('users.id'))->values();
    }

    /** Copia los archivos elegidos de otra publicación (reutilizar). */
    private function copiarAdjuntos(MkPublicacion $origen, array $indices, MkEspacio $destino): array
    {
        $indices = collect($indices)->map('intval');

        return collect($origen->adjuntos ?? [])->filter(fn ($a, $i) => $indices->contains($i))->map(function ($a) use ($destino) {
            if (($a['tipo'] ?? '') !== 'archivo' || ! Storage::disk('public')->exists($a['ruta'])) {
                return ($a['tipo'] ?? '') === 'enlace' ? $a : null;
            }
            $nueva = 'marketing/espacios/'.$destino->id.'/'.\Illuminate\Support\Str::random(24).'.'.pathinfo($a['ruta'], PATHINFO_EXTENSION);
            Storage::disk('public')->copy($a['ruta'], $nueva);

            return ['ruta' => $nueva] + $a;
        })->filter()->values()->all();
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
                'user_id' => $uid, 'status' => 'pendiente', 'progress' => 0, 'created_by' => $quien->id ?: $pub->created_by,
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
                \Illuminate\Support\Str::limit($c->texto, 160), $this->urlEntrega($task, $quien), 'Abrir', $task->espacio);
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
            'Revisa la entrega para aprobarla o devolverla con correcciones.', $this->urlEntrega($task, null), 'Revisar entrega', $task->espacio,
            ['entrega_por_revisar', [\App\Support\WhatsApp\AvisoInterno::persona($quien->name), $task->title.($tarde ? ' (tarde)' : ''), $task->espacio?->nombre ?? 'Marketing']]);
    }

    /** Anular la entrega para corregir algo antes de que la revisen. */
    public function anularEntrega(Task $task): void
    {
        if ($task->status !== 'revision') {
            throw ValidationException::withMessages(['entrega' => 'Solo se puede anular una entrega que aún no se revisa.']);
        }
        $task->update(['status' => 'en_proceso', 'entregado_at' => null]);
    }

    public function aprobar(Task $task, User $quien, ?float $calificacion = null): void
    {
        $this->validarCalificacion($task, $calificacion);
        $task->update(['status' => 'completada', 'rejection_comment' => null, 'progress' => 100]
            + ($calificacion !== null ? ['calificacion' => $calificacion] : []));
        $nota = $task->fresh('publicacion')->calificacionTexto();
        $this->avisar(collect([$task->user])->filter(), 'Aprobaron «'.$task->title.'»',
            $quien->name.' aprobó tu entrega'.($nota ? ' con '.$nota : '').'.', $this->urlEntrega($task, $task->user), 'Abrir', $task->espacio,
            ['entrega_revisada', [\App\Support\WhatsApp\AvisoInterno::persona($quien->name), $task->title, 'aprobada'.($nota ? ' con '.$nota : '')]]);
    }

    /** Poner o cambiar la calificación sin cambiar el estado (como «calificar» en el aula). */
    public function calificar(Task $task, User $quien, ?float $calificacion): void
    {
        $this->validarCalificacion($task, $calificacion);
        $antes = $task->calificacion;
        $task->update(['calificacion' => $calificacion]);
        if ($calificacion !== null && (float) $antes !== $calificacion) {
            $this->avisar(collect([$task->user])->filter(), 'Calificaron «'.$task->title.'»',
                $quien->name.' calificó tu trabajo: '.$task->fresh('publicacion')->calificacionTexto().'.', $this->urlEntrega($task, $task->user), 'Abrir', $task->espacio,
                ['entrega_revisada', [\App\Support\WhatsApp\AvisoInterno::persona($quien->name), $task->title, 'calificada con '.$task->fresh('publicacion')->calificacionTexto()]]);
        }
    }

    private function validarCalificacion(Task $task, ?float $calificacion): void
    {
        $max = $task->publicacion?->puntos ?? 1000;
        if ($calificacion !== null && ($calificacion < 0 || $calificacion > $max)) {
            throw ValidationException::withMessages(['calificacion' => 'La calificación va de 0 a '.$max.'.']);
        }
    }

    /** Responder una pregunta: queda «Respondida» (no pasa por revisión de flyers). */
    public function responder(Task $task, string $respuesta): void
    {
        $pub = $task->publicacion;
        if (! $pub?->esPregunta()) {
            throw ValidationException::withMessages(['respuesta' => 'Esto no es una pregunta.']);
        }
        if ($task->calificacion !== null) {
            throw ValidationException::withMessages(['respuesta' => 'Ya está calificada: no se puede cambiar la respuesta.']);
        }
        $respuesta = trim($respuesta);
        if ($pub->pregunta_tipo === 'opciones' && ! in_array($respuesta, $pub->opciones ?? [], true)) {
            throw ValidationException::withMessages(['respuesta' => 'Elige una de las opciones.']);
        }
        $task->update([
            'respuesta' => $respuesta, 'status' => 'completada', 'progress' => 100,
            'entregado_at' => $task->entregado_at ?? now(),
        ]);
    }

    public function devolver(Task $task, User $quien, string $comentario): void
    {
        $task->update(['status' => 'pendiente', 'rejection_comment' => trim($comentario), 'entregado_at' => null]);
        MkComentario::create(['task_id' => $task->id, 'user_id' => $quien->id, 'texto' => 'Correcciones: '.trim($comentario)]);
        $this->avisar(collect([$task->user])->filter(), 'Te devolvieron «'.$task->title.'» con correcciones',
            \Illuminate\Support\Str::limit(trim($comentario), 200), $this->urlEntrega($task, $task->user), 'Ver correcciones', $task->espacio,
            ['entrega_revisada', [\App\Support\WhatsApp\AvisoInterno::persona($quien->name), $task->title, 'devuelta con correcciones']]);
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
        if ($pub->asignable()) {
            $vence = $pub->vence_en ? ' · entrega '.$pub->vence_en->translatedFormat('j M, H:i') : '';
            $que = $pub->esPregunta() ? 'Pregunta nueva' : 'Tarea nueva';
            $this->avisar(User::whereIn('id', $asignados)->get()->reject(fn ($u) => $u->id === $quien->id),
                $que.' en '.$espacio->nombre.': '.$pub->titulo, $quien->name.($pub->esPregunta() ? ' te hizo una pregunta: «' : ' te asignó «').$pub->titulo.'»'.$vence.'.',
                $url, $pub->esPregunta() ? 'Responder' : 'Ver la tarea', $espacio,
                $pub->esPregunta() ? null : ['tarea_asignada', [\App\Support\WhatsApp\AvisoInterno::persona($quien->name), $espacio->nombre, $pub->titulo, $pub->vence_en ? $pub->vence_en->translatedFormat('j \d\e F, H:i') : 'sin fecha']]);

            return;
        }
        $titulo = $pub->tipo === 'aviso' ? 'Aviso en '.$espacio->nombre : 'Material nuevo en '.$espacio->nombre.': '.$pub->titulo;
        $texto = $pub->tipo === 'aviso' ? \Illuminate\Support\Str::limit($pub->instrucciones, 200) : $quien->name.' publicó «'.$pub->titulo.'».';
        $this->avisar($espacio->personas()->get()->reject(fn ($u) => $u->id === $quien->id), $titulo, $texto, $url, 'Abrir', $espacio);
    }

    private function urlEntrega(Task $task, ?User $para): string
    {
        $pub = $task->publicacion;

        return route('marketing.espacios.publicacion', [$task->espacio_id, $pub]).($para && (int) $para->id === (int) $task->user_id ? '' : '?entrega='.$task->id);
    }

    private function avisar(Collection $usuarios, string $titulo, string $texto, string $url, string $boton = 'Abrir', ?MkEspacio $espacio = null, ?array $whatsapp = null): void
    {
        // Quien silenció el espacio no recibe avisos de él.
        if ($espacio && $usuarios->isNotEmpty()) {
            $callados = DB::table('mk_espacio_miembros')->where('espacio_id', $espacio->id)->where('silenciado', true)->pluck('user_id');
            $usuarios = $usuarios->reject(fn ($u) => $callados->contains($u->id));
        }
        if ($usuarios->isEmpty()) {
            return;
        }
        try {
            Notification::send($usuarios, new EspacioMarketingAviso($titulo, $texto, $url, $boton, $whatsapp));
        } catch (\Throwable $e) {
            report($e); // Un correo que falla no detiene el trabajo.
        }
    }
}
