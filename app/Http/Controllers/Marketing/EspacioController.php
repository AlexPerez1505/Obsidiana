<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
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
        $u = $request->user();
        $vista = in_array($request->query('vista'), ['pendientes', 'revisar', 'calendario', 'archivados'], true) ? $request->query('vista') : 'espacios';

        $lista = MkEspacio::visiblesPara($u)->where('archivado', $vista === 'archivados')
            ->with(['responsables', 'publicaciones' => fn ($q) => $q->where('tipo', 'tarea')->whereNotNull('vence_en')
                ->where('vence_en', '>=', now())->orderBy('vence_en')])
            ->withCount('personas')->orderBy('es_general')->orderBy('nombre')->get();

        $pendientes = $this->espacios->pendientesDe($u);
        $porRevisar = $this->espacios->porRevisar($u);

        // Calendario: semana a semana con las fechas de entrega.
        $mes = $vista === 'calendario' ? $this->mes($request) : null;
        $delMes = collect();
        if ($mes) {
            $ids = MkEspacio::visiblesPara($u)->where('archivado', false)->pluck('id');
            $delMes = MkPublicacion::with('espacio')->where('tipo', 'tarea')->whereIn('espacio_id', $ids)
                ->when($request->filled('espacio'), fn ($q) => $q->where('espacio_id', (int) $request->query('espacio')))
                ->whereBetween('vence_en', [$mes->copy()->startOfMonth()->startOfWeek(), $mes->copy()->endOfMonth()->endOfWeek()])
                ->orderBy('vence_en')->get()->groupBy(fn ($p) => $p->vence_en->toDateString());
        }

        return view('structure.gestion_marketing.espacios.index', [
            'vista' => $vista,
            'espacios' => $lista,
            'pendientes' => $pendientes,
            'porRevisar' => $porRevisar,
            'mes' => $mes,
            'delMes' => $delMes,
            'todosLosEspacios' => MkEspacio::visiblesPara($u)->where('archivado', false)->orderBy('nombre')->get(['id', 'nombre', 'color']),
            'usuarios' => $this->usuarios(),
            'puedeCrear' => $u->can('marketing.editar'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $e = $this->espacios->guardarEspacio($request, $request->user());

        return redirect()->route('marketing.espacios.show', [$e, 'tab' => 'personas'])->with('status', 'Espacio creado. Revisa quién está en él.');
    }

    public function show(Request $request, MkEspacio $espacio): View
    {
        $u = $request->user();
        abort_unless($espacio->puedeVer($u), 403, 'No estás en este espacio.');
        $espacio->load('personas');
        $gestiona = $espacio->gestiona($u);
        $tab = in_array($request->query('tab'), ['trabajo', 'personas', 'entregas'], true) ? $request->query('tab') : 'tablon';

        $pubs = $espacio->publicaciones()->with(['autor', 'comentarios.autor', 'modulo'])
            ->withCount('comentarios')->latest('id')->get();
        $misEntregas = Task::where('user_id', $u->id)->whereIn('publicacion_id', $pubs->pluck('id'))->get()->keyBy('publicacion_id');
        $entregas = $gestiona
            ? Task::whereIn('publicacion_id', $pubs->pluck('id'))->get()->groupBy('publicacion_id')
            : collect();

        return view('structure.gestion_marketing.espacios.show', [
            'espacio' => $espacio,
            'tab' => $tab,
            'gestiona' => $gestiona,
            'publicaciones' => $pubs,
            'modulos' => $espacio->modulos()->get(),
            'misEntregas' => $misEntregas,
            'entregas' => $entregas,
            'proximas' => $pubs->where('tipo', 'tarea')->filter(fn ($p) => $p->vence_en && $p->vence_en->isFuture())->sortBy('vence_en')->take(4),
            'usuarios' => $gestiona ? $this->usuarios() : collect(),
        ]);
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
        $tipo = in_array($request->query('tipo'), ['tarea', 'material'], true) ? $request->query('tipo') : 'tarea';

        return $this->formulario($espacio, new MkPublicacion(['tipo' => $tipo, 'modulo_id' => $request->query('modulo'), 'prioridad' => 'media']));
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

        return $pub->tipo === 'aviso'
            ? back()->with('status', 'Aviso publicado.')
            : redirect()->route('marketing.espacios.publicacion', [$espacio, $pub])->with('status', $pub->esTarea() ? 'Tarea asignada.' : 'Material publicado.');
    }

    public function actualizar(Request $request, MkEspacio $espacio, MkPublicacion $publicacion): RedirectResponse
    {
        $this->gestionar($request, $espacio);
        $this->deEspacio($espacio, $publicacion);
        $this->espacios->publicar($espacio, $request, $request->user(), $publicacion);

        return redirect()->route('marketing.espacios.publicacion', [$espacio, $publicacion])->with('status', 'Cambios guardados.');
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
        $u = $request->user();
        abort_unless($espacio->puedeVer($u), 403, 'No estás en este espacio.');
        $this->deEspacio($espacio, $publicacion);
        $espacio->load('personas');
        $gestiona = $espacio->gestiona($u);
        $publicacion->load('autor', 'modulo', 'revisor', 'comentarios.autor');

        $entregas = $gestiona ? $publicacion->entregas()->with('user', 'comentariosPrivados.autor')->get()->sortBy(fn ($t) => $t->user?->name) : collect();
        $mia = $publicacion->entregas()->with('comentariosPrivados.autor')->where('user_id', $u->id)->first();
        $abierta = $gestiona && $request->filled('entrega') ? $entregas->firstWhere('id', (int) $request->query('entrega')) : null;

        return view('structure.gestion_marketing.espacios.publicacion', compact('espacio', 'publicacion', 'gestiona', 'entregas', 'mia', 'abierta'));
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
        $this->espacios->aprobar($task, $request->user());

        return back()->with('status', 'Entrega aprobada.');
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

    private function formulario(MkEspacio $espacio, MkPublicacion $pub): View
    {
        $espacio->load('personas');

        return view('structure.gestion_marketing.espacios.publicar', [
            'espacio' => $espacio,
            'pub' => $pub,
            'modulos' => $espacio->modulos()->get(),
            'asignados' => $pub->exists ? $pub->entregas()->pluck('user_id')->all() : null,
        ]);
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

    private function mes(Request $request): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m', (string) $request->query('mes', now()->format('Y-m')))->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
