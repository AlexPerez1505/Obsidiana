<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\MkAjuste;
use App\Models\MkEspacio;
use App\Models\MkModulo;
use App\Models\MkPublicacion;
use App\Models\Task;
use App\Models\User;
use App\Services\Marketing\Espacios;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espacios de trabajo de Marketing: portada con tarjetas, pendientes,
 * por revisar y calendario; dentro de cada espacio Tablón, Trabajo,
 * Personas y Entregas.
 */
class EspacioController extends Controller
{
    public function __construct(private Espacios $espacios) {}

    public function index(Request $request): View
    {
        $this->espacios->publicarProgramadas();
        $u = $request->user();
        $vista = in_array($request->query('vista'), ['pendientes', 'revisar', 'calendario', 'archivados', 'ajustes'], true) ? $request->query('vista') : 'espacios';

        $lista = MkEspacio::visiblesPara($u)->where('archivado', $vista === 'archivados')
            ->with(['responsables', 'personas', 'publicaciones' => fn ($q) => $q->publicadas()->whereIn('tipo', ['tarea', 'pregunta'])->whereNotNull('vence_en')
                ->whereBetween('vence_en', [now()->startOfDay(), now()->addDays(7)->endOfDay()])->orderBy('vence_en')])
            ->withCount('personas')->orderBy('es_general')->orderBy('nombre')->get();

        $pendientes = $this->espacios->pendientesDe($u);
        $porRevisar = $this->espacios->porRevisar($u);

        // «Para revisar» como en el aula: cada tarea con entregadas / asignadas / aprobadas.
        $paraRevisar = collect();
        if ($vista === 'revisar') {
            $ids = MkEspacio::visiblesPara($u)->where('archivado', false)->with('personas')->get()->filter->gestiona($u)->pluck('id');
            $paraRevisar = MkPublicacion::with('espacio')->publicadas()->whereIn('tipo', ['tarea', 'pregunta'])->whereIn('espacio_id', $ids)
                ->when($request->filled('espacio'), fn ($q) => $q->where('espacio_id', (int) $request->query('espacio')))
                ->withCount([
                    'entregas',
                    'entregas as por_revisar_count' => fn ($q) => $q->where('status', 'revision'),
                    'entregas as hechas_count' => fn ($q) => $q->where('status', 'completada'),
                    'entregas as calificadas_count' => fn ($q) => $q->whereNotNull('calificacion'),
                ])
                ->having('entregas_count', '>', 0)
                ->orderByDesc('por_revisar_count')->orderByDesc('vence_en')->get();
        }

        // Calendario: por mes o por semana, con las fechas de entrega.
        $modo = $request->query('modo') === 'semana' ? 'semana' : 'mes';
        $mes = $vista === 'calendario' ? $this->mes($request) : null;
        $semana = $vista === 'calendario' ? $this->semana($request) : null;
        $delMes = collect();
        if ($mes) {
            [$desde, $hasta] = $modo === 'semana'
                ? [$semana->copy(), $semana->copy()->endOfWeek()]
                : [$mes->copy()->startOfMonth()->startOfWeek(), $mes->copy()->endOfMonth()->endOfWeek()];
            $ids = MkEspacio::visiblesPara($u)->where('archivado', false)->pluck('id');
            $delMes = MkPublicacion::with('espacio')->publicadas()->whereIn('tipo', ['tarea', 'pregunta'])->whereIn('espacio_id', $ids)
                ->when($request->filled('espacio'), fn ($q) => $q->where('espacio_id', (int) $request->query('espacio')))
                ->whereBetween('vence_en', [$desde, $hasta])
                ->orderBy('vence_en')->get()->groupBy(fn ($p) => $p->vence_en->toDateString());
        }

        return view('structure.gestion_marketing.espacios.index', [
            'vista' => $vista,
            'espacios' => $lista,
            'pendientes' => $pendientes,
            'porRevisar' => $porRevisar,
            'paraRevisar' => $paraRevisar,
            'mes' => $mes,
            'semana' => $semana,
            'modo' => $modo,
            'delMes' => $delMes,
            'todosLosEspacios' => MkEspacio::visiblesPara($u)->where('archivado', false)->orderBy('nombre')->get(['id', 'nombre', 'color']),
            'usuarios' => $this->usuarios(),
            'puedeCrear' => $u->can('marketing.editar'),
            'correo' => MkAjuste::correoActivo($u->id),
            'misEspacios' => $vista === 'ajustes' ? MkEspacio::whereHas('personas', fn ($q) => $q->where('users.id', $u->id))
                ->with(['personas' => fn ($q) => $q->where('users.id', $u->id)])->where('archivado', false)->orderBy('nombre')->get() : collect(),
        ]);
    }

    public function unirse(Request $request): RedirectResponse
    {
        $request->validate(['codigo' => ['required', 'string', 'max:20']], ['codigo.required' => 'Escribe el código del espacio.']);
        $e = $this->espacios->unirse($request->input('codigo'), $request->user());

        return redirect()->route('marketing.espacios.show', $e)->with('status', 'Ya estás en «'.$e->nombre.'».');
    }

    public function ajustes(Request $request): RedirectResponse
    {
        $u = $request->user();
        MkAjuste::updateOrCreate(['user_id' => $u->id], ['correo' => $request->boolean('correo')]);
        $callados = collect($request->input('silenciados', []))->map('intval');
        foreach (MkEspacio::whereHas('personas', fn ($q) => $q->where('users.id', $u->id))->get() as $e) {
            $this->espacios->silenciar($e, $u, $callados->contains($e->id));
        }

        return back()->with('status', 'Ajustes guardados.');
    }

    public function store(Request $request): RedirectResponse
    {
        $e = $this->espacios->guardarEspacio($request, $request->user());

        return redirect()->route('marketing.espacios.show', [$e, 'tab' => 'personas'])->with('status', 'Espacio creado. Revisa quién está en él.');
    }

    public function show(Request $request, MkEspacio $espacio): View
    {
        $this->espacios->publicarProgramadas();
        $u = $request->user();
        abort_unless($espacio->puedeVer($u), 403, 'No estás en este espacio.');
        $espacio->load('personas');
        $gestiona = $espacio->gestiona($u);
        $tab = in_array($request->query('tab'), ['trabajo', 'personas', 'entregas', 'archivos'], true) ? $request->query('tab') : 'tablon';

        $pubs = $espacio->publicaciones()->with(['autor', 'comentarios.autor', 'modulo'])
            ->when(! $gestiona, fn ($q) => $q->publicadas())
            ->withCount('comentarios')->latest('created_at')->latest('id')->get();
        $misEntregas = Task::where('user_id', $u->id)->whereIn('publicacion_id', $pubs->pluck('id'))->get()->keyBy('publicacion_id');
        $entregas = $gestiona
            ? Task::with('publicacion')->whereIn('publicacion_id', $pubs->pluck('id'))->get()->groupBy('publicacion_id')
            : collect();

        return view('structure.gestion_marketing.espacios.show', [
            'espacio' => $espacio,
            'tab' => $tab,
            'gestiona' => $gestiona,
            'publicaciones' => $pubs,
            'modulos' => $espacio->modulos()->get(),
            'misEntregas' => $misEntregas,
            'entregas' => $entregas,
            'proximas' => $pubs->filter(fn ($p) => $p->publicada() && $p->asignable() && $p->vence_en && $p->vence_en->isFuture())
                ->filter(fn ($p) => $gestiona || $misEntregas->has($p->id))->sortBy('vence_en')->take(4),
            'usuarios' => $gestiona ? $this->usuarios() : collect(),
            'archivos' => $tab === 'archivos' ? $this->archivosDe($espacio, $pubs, $gestiona, $u) : collect(),
            'silenciado' => (bool) $espacio->personas->firstWhere('id', $u->id)?->pivot->silenciado,
        ]);
    }

    /** «Tu trabajo» de una persona en el espacio (como «Ver tu trabajo» del aula). */
    public function trabajoDe(Request $request, MkEspacio $espacio, ?User $persona = null): View
    {
        $u = $request->user();
        abort_unless($espacio->puedeVer($u), 403, 'No estás en este espacio.');
        $espacio->load('personas');
        $persona ??= $u;
        abort_unless($persona->id === $u->id || $espacio->gestiona($u), 403, 'Solo ves tu propio trabajo.');

        $filtro = in_array($request->query('f'), ['asignado', 'entregado', 'devuelto', 'calificado', 'atrasado'], true) ? $request->query('f') : 'todo';
        $tareas = Task::with('publicacion')->where('user_id', $persona->id)->where('espacio_id', $espacio->id)->whereNotNull('publicacion_id')
            ->get()->sortByDesc(fn ($t) => $t->publicacion?->vence_en ?? $t->created_at)->values();
        $lista = $tareas->filter(fn (Task $t) => match ($filtro) {
            'asignado' => in_array($t->estadoEntrega(), ['asignada', 'en_curso'], true),
            'entregado' => in_array($t->estadoEntrega(), ['entregada', 'aprobada', 'respondida'], true),
            'devuelto' => $t->estadoEntrega() === 'devuelta',
            'calificado' => $t->calificacion !== null,
            'atrasado' => $t->atrasada(),
            default => true,
        });

        return view('structure.gestion_marketing.espacios.trabajo', [
            'espacio' => $espacio, 'persona' => $persona, 'tareas' => $tareas, 'lista' => $lista, 'filtro' => $filtro,
            'gestiona' => $espacio->gestiona($u),
            'gente' => $espacio->gestiona($u) ? $espacio->personas->sortBy('name') : collect(),
        ]);
    }

    public function silenciar(Request $request, MkEspacio $espacio): RedirectResponse
    {
        abort_unless($espacio->personas()->where('users.id', $request->user()->id)->exists(), 403);
        $this->espacios->silenciar($espacio, $request->user(), $request->boolean('silenciar'));

        return back()->with('status', $request->boolean('silenciar') ? 'Espacio silenciado: ya no te llegan sus avisos.' : 'Volverás a recibir los avisos de este espacio.');
    }

    public function quitarPersona(Request $request, MkEspacio $espacio, User $persona): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->espacios->quitarPersona($espacio, $persona->id);

        return back()->with('status', $persona->name.' ya no está en el espacio. Sus entregas se conservan.');
    }

    public function update(Request $request, MkEspacio $espacio): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->espacios->guardarEspacio($request, $request->user(), $espacio);

        return back()->with('status', 'Espacio actualizado.');
    }

    public function personas(Request $request, MkEspacio $espacio): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $data = $request->validate([
            'responsables' => ['nullable', 'array'], 'responsables.*' => ['integer', 'exists:users,id'],
            'miembros' => ['nullable', 'array'], 'miembros.*' => ['integer', 'exists:users,id'],
        ]);
        $resp = collect($data['responsables'] ?? [])->map('intval');
        if ($resp->isEmpty()) {
            return back()->withErrors(['responsables' => 'El espacio necesita al menos un responsable.']);
        }
        $this->espacios->ponerPersonas($espacio, $resp, collect($data['miembros'] ?? [])->map('intval'));

        return back()->with('status', 'Personas actualizadas.');
    }

    public function archivar(Request $request, MkEspacio $espacio): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->espacios->archivar($espacio, ! $espacio->archivado);

        return redirect()->route('marketing.espacios.index')
            ->with('status', $espacio->archivado ? 'Espacio archivado. Lo encuentras en «Archivados».' : 'Espacio restaurado.');
    }

    // ---------------------------------------------------------------- módulos

    public function crearModulo(Request $request, MkEspacio $espacio): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $request->validate(['nombre' => ['required', 'string', 'max:120']], ['nombre.required' => 'Ponle nombre al módulo.']);
        $this->espacios->crearModulo($espacio, $request->input('nombre'));

        return redirect()->route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo'])->with('status', 'Módulo creado.');
    }

    public function editarModulo(Request $request, MkEspacio $espacio, MkModulo $modulo): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        abort_unless($modulo->espacio_id === $espacio->id, 404);
        if ($request->filled('mover')) {
            $this->espacios->moverModulo($modulo, (int) $request->input('mover'));
        } else {
            $request->validate(['nombre' => ['required', 'string', 'max:120']]);
            $modulo->update(['nombre' => trim($request->input('nombre'))]);
        }

        return redirect()->route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo']);
    }

    public function borrarModulo(Request $request, MkEspacio $espacio, MkModulo $modulo): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        abort_unless($modulo->espacio_id === $espacio->id, 404);
        $modulo->delete(); // Lo que tenía queda «Sin módulo».

        return redirect()->route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo'])->with('status', 'Módulo eliminado. Lo que tenía quedó sin módulo.');
    }

    // ----------------------------------------------------------- publicaciones

    public function nueva(Request $request, MkEspacio $espacio): View
    {
        $this->gestionar($request, $espacio);
        $u = $request->user();

        // Reutilizar: copia una publicación de cualquier espacio que esta persona gestione.
        $origen = null;
        if ($request->filled('desde')) {
            $origen = MkPublicacion::with('espacio.personas')->find((int) $request->query('desde'));
            abort_unless($origen && $origen->tipo !== 'aviso' && $origen->espacio?->gestiona($u), 404);
        }
        $tipo = $origen?->tipo ?? (in_array($request->query('tipo'), ['tarea', 'pregunta', 'material'], true) ? $request->query('tipo') : 'tarea');
        $pub = new MkPublicacion(['tipo' => $tipo, 'modulo_id' => $request->query('modulo'), 'prioridad' => 'media', 'pregunta_tipo' => 'corta']);
        if ($origen) {
            $pub->fill($origen->only(['titulo', 'instrucciones', 'categoria', 'plataformas', 'prioridad', 'puntos', 'pregunta_tipo', 'opciones', 'ver_respuestas']));
        }

        return $this->formulario($espacio, $pub, $origen);
    }

    /** Elegir qué publicación reutilizar (de este u otro espacio). */
    public function reutilizar(Request $request, MkEspacio $espacio): View
    {
        $this->gestionar($request, $espacio);
        $u = $request->user();
        $ids = MkEspacio::visiblesPara($u)->with('personas')->get()->filter->gestiona($u)->pluck('id');
        $q = trim((string) $request->query('q'));
        $pubs = MkPublicacion::with('espacio')->whereIn('espacio_id', $ids)->where('tipo', '!=', 'aviso')
            ->when($request->filled('de'), fn ($w) => $w->where('espacio_id', (int) $request->query('de')))
            ->when($q !== '', fn ($w) => $w->where('titulo', 'like', '%'.$q.'%'))
            ->latest('id')->limit(80)->get();

        return view('structure.gestion_marketing.espacios.reutilizar', [
            'espacio' => $espacio, 'pubs' => $pubs, 'q' => $q,
            'origenes' => MkEspacio::whereIn('id', $ids)->orderBy('nombre')->get(['id', 'nombre', 'color']),
        ]);
    }

    public function publicarAhora(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->deEspacio($espacio, $publicacion);
        $this->espacios->publicarAhora($publicacion, $request->user());

        return back()->with('status', 'Publicado.');
    }

    public function editar(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): View
    {
        $this->gestionar($request, $espacio);
        $this->deEspacio($espacio, $publicacion);

        return $this->formulario($espacio, $publicacion);
    }

    public function publicar(Request $request, MkEspacio $espacio): RedirectResponse
    {
        $u = $request->user();
        // Los avisos del tablón los puede dejar cualquiera del espacio; tareas y materiales, quien lo gestiona.
        $request->input('tipo') === 'aviso' ? abort_unless($espacio->puedeVer($u), 403) : $this->gestionar($request, $espacio);
        $pub = $this->espacios->publicar($espacio, $request, $u);

        if ($pub->tipo === 'aviso') {
            return back()->with('status', match ($pub->estado) { 'borrador' => 'Aviso guardado como borrador.', 'programada' => 'Aviso programado.', default => 'Aviso publicado.' });
        }

        return redirect()->route('marketing.espacios.publicacion', [$espacio, $pub])->with('status', $this->mensaje($pub));
    }

    public function actualizar(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->deEspacio($espacio, $publicacion);
        $antes = $publicacion->estado;
        $this->espacios->publicar($espacio, $request, $request->user(), $publicacion);
        $publicacion->refresh();

        return redirect()->route('marketing.espacios.publicacion', [$espacio, $publicacion])
            ->with('status', $antes !== 'publicada' ? $this->mensaje($publicacion) : 'Cambios guardados.');
    }

    public function borrar(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): RedirectResponse
    {
        $this->deEspacio($espacio, $publicacion);
        $u = $request->user();
        abort_unless($espacio->gestiona($u) || (int) $publicacion->created_by === (int) $u->id, 403);
        $tab = $publicacion->tipo === 'aviso' ? 'tablon' : 'trabajo';
        $this->espacios->borrarPublicacion($publicacion);

        return redirect()->route('marketing.espacios.show', [$espacio, 'tab' => $tab])->with('status', 'Publicación eliminada.');
    }

    public function publicacion(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): View
    {
        $this->espacios->publicarProgramadas();
        $u = $request->user();
        abort_unless($espacio->puedeVer($u), 403, 'No estás en este espacio.');
        $this->deEspacio($espacio, $publicacion);
        $espacio->load('personas');
        $gestiona = $espacio->gestiona($u);
        abort_unless($gestiona || $publicacion->fresh()->publicada(), 404);
        $publicacion->refresh()->load('autor', 'modulo', 'revisor', 'comentarios.autor');

        $entregas = $gestiona ? $publicacion->entregas()->with('user', 'comentariosPrivados.autor', 'publicacion')->get()->sortBy(fn ($t) => $t->user?->name) : collect();
        $mia = $publicacion->entregas()->with('comentariosPrivados.autor', 'publicacion')->where('user_id', $u->id)->first();
        $abierta = $gestiona && $request->filled('entrega') ? $entregas->firstWhere('id', (int) $request->query('entrega')) : null;

        // Pregunta con «ver respuestas de los demás»: se ven después de responder.
        $respuestas = collect();
        if ($publicacion->esPregunta() && ($gestiona || ($publicacion->ver_respuestas && filled($mia?->respuesta)))) {
            $respuestas = $publicacion->entregas()->with('user')->whereNotNull('respuesta')->get()->sortBy(fn ($t) => $t->user?->name);
        }

        return view('structure.gestion_marketing.espacios.publicacion', compact('espacio', 'publicacion', 'gestiona', 'entregas', 'mia', 'abierta', 'respuestas'));
    }

    public function comentar(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): RedirectResponse
    {
        abort_unless($espacio->puedeVer($request->user()), 403);
        $this->deEspacio($espacio, $publicacion);
        $request->validate(['texto' => ['required', 'string', 'max:5000']], ['texto.required' => 'Escribe el comentario.']);
        $this->espacios->comentar($publicacion, null, $request->user(), $request->input('texto'));

        return back();
    }

    // ----------------------------------------------------------------- entregas

    public function adjuntar(Request $request, Task $task): RedirectResponse
    {
        $this->propia($request, $task);
        $this->espacios->adjuntarAEntrega($task, $request);

        return back()->with('status', 'Agregado a tu trabajo.');
    }

    public function quitarArchivo(Request $request, Task $task, int $indice): RedirectResponse
    {
        $this->propia($request, $task);
        abort_if($task->status === 'completada', 403, 'Ya está aprobada.');
        $this->espacios->quitarArchivo($task, $indice);

        return back();
    }

    public function entregar(Request $request, Task $task): RedirectResponse
    {
        $this->propia($request, $task);
        $this->espacios->entregar($task, $request->user());

        return back()->with('status', 'Entregado. Te avisamos cuando lo revisen.');
    }

    public function anular(Request $request, Task $task): RedirectResponse
    {
        $this->propia($request, $task);
        $this->espacios->anularEntrega($task);

        return back()->with('status', 'Entrega anulada: corrige y vuelve a entregar.');
    }

    public function aprobar(Request $request, Task $task): RedirectResponse
    {
        $this->revisa($request, $task);
        $request->validate(['calificacion' => ['nullable', 'numeric']]);
        $this->espacios->aprobar($task, $request->user(), $request->filled('calificacion') ? (float) $request->input('calificacion') : null);

        return back()->with('status', 'Entrega aprobada.');
    }

    public function calificar(Request $request, Task $task): RedirectResponse
    {
        $this->revisa($request, $task);
        $request->validate(['calificacion' => ['nullable', 'numeric']]);
        $this->espacios->calificar($task, $request->user(), $request->filled('calificacion') ? (float) $request->input('calificacion') : null);

        return back()->with('status', 'Calificación guardada.');
    }

    public function responder(Request $request, Task $task): RedirectResponse
    {
        $this->propia($request, $task);
        $request->validate(['respuesta' => ['required', 'string', 'max:5000']], ['respuesta.required' => 'Escribe o elige tu respuesta.']);
        $this->espacios->responder($task, $request->input('respuesta'));

        return back()->with('status', 'Respuesta enviada.');
    }

    public function devolver(Request $request, Task $task): RedirectResponse
    {
        $this->revisa($request, $task);
        $request->validate(['comentario' => ['required', 'string', 'max:5000']], ['comentario.required' => 'Escribe qué hay que corregir.']);
        $this->espacios->devolver($task, $request->user(), $request->input('comentario'));

        return back()->with('status', 'Devuelta con correcciones.');
    }

    public function comentarEntrega(Request $request, Task $task): RedirectResponse
    {
        $u = $request->user();
        abort_unless((int) $task->user_id === (int) $u->id || $task->espacio?->gestiona($u), 403);
        $request->validate(['texto' => ['required', 'string', 'max:5000']], ['texto.required' => 'Escribe el comentario.']);
        $this->espacios->comentar(null, $task, $u, $request->input('texto'));

        return back();
    }

    // ----------------------------------------------------------------- internos

    private function formulario(MkEspacio $espacio, MkPublicacion $pub, ?MkPublicacion $origen = null): View
    {
        $espacio->load('personas');

        // A quién está asignada: lo guardado (borradores) o las entregas que ya existen.
        $asignados = null;
        if ($pub->exists) {
            $asignados = $pub->asignados ?? ($pub->publicada() ? $pub->entregas()->pluck('user_id')->all() : null);
        }

        return view('structure.gestion_marketing.espacios.publicar', [
            'espacio' => $espacio,
            'pub' => $pub,
            'origen' => $origen,
            'modulos' => $espacio->modulos()->get(),
            'asignados' => $asignados,
        ]);
    }

    private function mensaje(MkPublicacion $pub): string
    {
        return match ($pub->estado) {
            'borrador' => 'Guardado como borrador: solo lo ven los responsables.',
            'programada' => 'Programado: se publica solo el '.$pub->publicar_en->translatedFormat('j \\d\\e F, H:i').'.',
            default => match ($pub->tipo) { 'tarea' => 'Tarea asignada.', 'pregunta' => 'Pregunta publicada.', default => 'Material publicado.' },
        };
    }

    /** Todo lo que se ha subido al espacio (la «carpeta» del aula). */
    private function archivosDe(MkEspacio $espacio, $pubs, bool $gestiona, User $u)
    {
        $items = collect();
        foreach ($pubs->filter(fn ($p) => $p->publicada() || $gestiona) as $p) {
            foreach ($p->adjuntos ?? [] as $a) {
                $items->push($a + ['origen' => $p->titulo ?: 'Aviso', 'url_origen' => $p->tipo === 'aviso'
                    ? route('marketing.espacios.show', $espacio) : route('marketing.espacios.publicacion', [$espacio, $p]),
                    'quien' => $p->autor?->name, 'fecha' => $p->created_at, 'clase' => 'material']);
            }
        }
        $entregas = Task::with('user', 'publicacion')->where('espacio_id', $espacio->id)->whereNotNull('publicacion_id')
            ->when(! $gestiona, fn ($q) => $q->where('user_id', $u->id))->get();
        foreach ($entregas as $t) {
            $url = route('marketing.espacios.publicacion', [$espacio, $t->publicacion_id]).($gestiona ? '?entrega='.$t->id : '');
            foreach ($t->entrega_archivos ?? [] as $a) {
                $items->push($a + ['origen' => 'Entrega de '.($t->user?->name ?? '—').' · '.$t->title, 'url_origen' => $url,
                    'quien' => $t->user?->name, 'fecha' => $t->entregado_at ?? $t->updated_at, 'clase' => 'entrega']);
            }
            if ($t->delivery_link) {
                $items->push(['tipo' => 'enlace', 'url' => $t->delivery_link, 'nombre' => parse_url($t->delivery_link, PHP_URL_HOST) ?: 'Enlace',
                    'origen' => 'Entrega de '.($t->user?->name ?? '—').' · '.$t->title, 'url_origen' => $url,
                    'quien' => $t->user?->name, 'fecha' => $t->entregado_at ?? $t->updated_at, 'clase' => 'entrega']);
            }
        }

        return $items->sortByDesc('fecha')->values();
    }

    private function gestionar(Request $request, MkEspacio $espacio): void
    {
        abort_unless($espacio->gestiona($request->user()), 403, 'Solo los responsables del espacio pueden hacer esto.');
    }

    private function deEspacio(MkEspacio $espacio, MkPublicacion $pub): void
    {
        abort_unless((int) $pub->espacio_id === (int) $espacio->id, 404);
    }

    private function propia(Request $request, Task $task): void
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id && $task->publicacion_id, 403, 'Esta entrega no es tuya.');
    }

    private function revisa(Request $request, Task $task): void
    {
        abort_unless($task->publicacion_id && $task->espacio?->gestiona($request->user()), 403, 'Solo los responsables revisan entregas.');
    }

    private function usuarios()
    {
        return User::where('status', User::STATUS_APPROVED)->orderBy('name')->get();
    }

    private function semana(Request $request): Carbon
    {
        try {
            return Carbon::parse((string) $request->query('semana', now()->toDateString()))->startOfWeek();
        } catch (\Throwable) {
            return now()->startOfWeek();
        }
    }

    private function mes(Request $request): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m', (string) $request->query('mes', now()->format('Y-m')))->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
