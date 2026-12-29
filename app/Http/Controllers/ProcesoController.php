<?php

namespace App\Http\Controllers;

use App\Models\PiezaProceso;
use App\Models\ProductoSerial;
use App\Models\User;
use App\Notifications\ProcesoAsignado;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Services\Almacen\ColasDeProcesos;
use App\Services\Inventario\FotoPorPedazos;
use App\Services\RutaDeProcesos;
use App\Support\ChecklistProceso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Las colas de trabajo: qué piezas están esperando en cada proceso.
 *
 * Una pieza aparece en la cola del proceso donde está parada. Al cerrar ese
 * paso avanza sola al siguiente de SU ruta, que no es la misma para todas:
 * puede ir a mantenimiento, o directo a stock si ya no le queda nada.
 *
 * Cerrar un paso no es apretar un botón: hay que responder el checklist de
 * salida y subir fotos de que quedó funcionando. Sin eso, la pieza no pasa
 * a stock.
 */
class ProcesoController extends Controller
{
    public function __construct(
        private readonly RutaDeProcesos $ruta,
        private readonly ColasDeProcesos $colas,
    ) {
    }

    public function index(): View
    {
        $pasos = $this->colas->pasosEnCola(auth()->user())
            ->with(['pieza.producto', 'pieza.procesos', 'responsable'])
            ->get();

        // Lo que ya salió y espera a que alguien lo note.
        $listas = $this->colas->listas();

        return view('structure.gestion_Inventario.procesos.index', [
            'pasos' => $pasos,
            'listas' => $listas,
            'resumen' => $this->colas->resumen($pasos, $listas),
            // A quién se le puede asignar una pieza (solo lo ve un admin).
            'personas' => auth()->user()?->isAdmin() ? $this->personasAsignables() : collect(),
            'serieSalieron' => $this->serieSalieron(),
            // Total real de piezas que ya salieron (la lista de abajo solo enseña las 12 más recientes).
            'totalSalieron' => \App\Models\ProductoSerial::query()
                ->where('estado', 'disponible')
                ->where('vendido', false)
                ->whereHas('procesos', fn ($q) => $q->where('estado', 'terminado'))
                ->count(),
        ]);
    }

    /**
     * Un administrador le pasa la pieza a alguien: queda como responsable
     * del paso y le llega el aviso. No cambia si está en cola o en curso.
     */
    public function asignar(Request $request, PiezaProceso $paso): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_if($paso->resuelto(), 422, 'Ese proceso ya se cerró.');

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', User::STATUS_APPROVED)],
        ], ['user_id.exists' => 'Esa persona no tiene una cuenta activa.']);

        $persona = User::findOrFail($data['user_id']);
        $antes = $paso->responsable_id;
        $paso->update(['responsable_id' => $persona->id]);

        if ($antes !== $persona->id && $persona->id !== $request->user()->id) {
            $aviso = new ProcesoAsignado($paso->fresh(['pieza.producto']), $request->user());
            \Illuminate\Support\defer(function () use ($persona, $aviso) {
                try {
                    $persona->notify($aviso);
                } catch (\Throwable $e) {
                    Log::warning('[Procesos] No salió el aviso de asignación', ['user_id' => $persona->id, 'error' => $e->getMessage()]);
                }
            });
        }

        return back()->with('status', "{$paso->pieza->codigo}: {$paso->nombre()} asignada a {$persona->name}.");
    }

    /** Cuentas activas; primero las que pueden trabajar procesos. */
    private function personasAsignables()
    {
        return User::query()
            ->where('status', User::STATUS_APPROVED)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'nombre' => $u->name,
                'puesto' => $u->position ?: ($u->isAdmin() ? 'Administrador' : 'Colaborador'),
                'foto' => $u->avatar ? $u->avatarUrl() : null,
                'trabaja' => $u->isAdmin() || $u->can('procesos.trabajar'),
            ])
            ->sortBy(fn ($p) => ($p['trabaja'] ? '0' : '1').mb_strtolower($p['nombre']))
            ->values();
    }

    /**
     * Piezas que terminaron sus procesos por mes (últimos 6), para la
     * gráfica de la tarjeta "Salieron y ya son stock": cada pieza cuenta una
     * vez, en el mes de su último proceso terminado.
     */
    private function serieSalieron(): array
    {
        $porPieza = PiezaProceso::query()
            ->where('estado', 'terminado')
            ->whereNotNull('terminado_en')
            ->where('terminado_en', '>=', now()->startOfMonth()->subMonths(5))
            ->whereHas('pieza', fn ($q) => $q->where('estado', 'disponible')->where('vendido', false))
            ->selectRaw('producto_serial_id, MAX(terminado_en) AS fecha')
            ->groupBy('producto_serial_id')
            ->get();

        return \App\Support\KpiSerie::mensual($porPieza, 'fecha');
    }

    /** La pantalla de trabajo de una pieza en un proceso. */
    public function show(Request $request, PiezaProceso $paso): View
    {
        abort_unless(ColasDeProcesos::puedeVer(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $paso->load(['pieza.producto', 'pieza.procesos', 'pieza.entrada', 'responsable', 'cerradoPor', 'avances.autor', 'refacciones.autor']);

        return view('structure.gestion_Inventario.procesos.show', [
            'paso' => $paso,
            'pieza' => $paso->pieza,
            // Con «ver todos» se puede abrir lo de otra persona, pero solo para consultar.
            'leToca' => ColasDeProcesos::leToca(auth()->user(), $paso),
            'checklist' => ChecklistProceso::para($paso),
            'siguientes' => $paso->pieza->procesos
                ->where('estado', 'pendiente')
                ->where('id', '!=', $paso->id),
            'volverUrl' => $this->returnUrl($request, route('inventory.procesos.index')),
            'catalogoRefacciones' => app(\App\Services\Almacen\TomaDeRefacciones::class)->catalogo(),
        ]);
    }

    private function returnUrl(Request $request, string $fallback): string
    {
        $returnTo = $request->query('return_to');

        return is_string($returnTo) && str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//')
            ? url($returnTo)
            : $fallback;
    }

    /** Alguien tomó la pieza y empezó a trabajarla. */
    public function iniciar(PiezaProceso $paso): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $this->ruta->iniciar($paso, auth()->id());

        return back()->with('status', "{$paso->pieza->codigo}: {$paso->nombre()} en curso, a tu nombre.");
    }

    /**
     * Cierra el paso con su verificación.
     *
     * Si el checklist no pasa o no hay fotos, no se cierra: se regresa el
     * porqué y la pieza se queda donde está.
     */
    public function terminar(Request $request, PiezaProceso $paso): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $data = $request->validate(ColasDeProcesos::reglasCierre(), ColasDeProcesos::MENSAJES_CIERRE);

        $razones = $this->colas->cerrar(
            $paso,
            $data['checklist'] ?? [],
            $request->file('evidencias') ?? [],
            $data['trabajo_realizado'] ?? null,
            $data['fotos_paths'] ?? []
        );

        if ($razones) {
            return back()->withInput()->withErrors(['cierre' => implode(' ', $razones)]);
        }

        $pieza = $paso->pieza->refresh()->load('procesos');
        $falta = $pieza->faltaTexto();

        $mensaje = "{$pieza->codigo}: {$paso->nombre()} terminado.";
        $mensaje .= $falta ? " Sigue en {$falta}." : ' Ya está disponible para venta.';

        return redirect()->route('inventory.procesos.index')->with('status', $mensaje);
    }

    /**
     * Guarda lo que va sin cerrar el proceso: el checklist contestado hasta
     * ahora, y la nota y fotos de hoy como un avance más de la bitácora.
     */
    public function avance(Request $request, PiezaProceso $paso): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $data = $request->validate(ColasDeProcesos::reglasAvance());

        $razones = $this->colas->guardarAvance(
            $paso,
            $data['checklist'] ?? [],
            $data['trabajo_realizado'] ?? null,
            $data['nota'] ?? null,
            $request->file('evidencias') ?? [],
            $data['fotos_paths'] ?? []
        );

        if ($razones) {
            return back()->withInput()->withErrors(['cierre' => implode(' ', $razones)]);
        }

        return redirect()->route('inventory.procesos.show', $paso)
            ->with('status', "Avance guardado. Puedes seguir mañana donde te quedaste.");
    }

    /** El ingeniero toma una refacción sin esperar autorización (inventario, fuera o por comprar). */
    public function tomarRefaccion(Request $request, PiezaProceso $paso, \App\Services\Almacen\TomaDeRefacciones $toma): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        abort_if($paso->resuelto(), 422, 'Este proceso ya se cerró.');
        $d = $request->validate(\App\Services\Almacen\TomaDeRefacciones::reglas(), \App\Services\Almacen\TomaDeRefacciones::MENSAJES);

        \Illuminate\Support\Facades\DB::transaction(function () use ($toma, $paso, $d) {
            $paso->refacciones()->create($toma->tomar($d) + ['user_id' => auth()->id()]);
        });

        return redirect(route('inventory.procesos.show', $paso).'#refacciones')->with('status', match ($d['origen']) {
            'inventario' => 'Refacción tomada: ya se descontó del inventario.',
            'comprar' => 'Refacción anotada para comprar. Sale en «Por comprar» de Refacciones.',
            default => 'Refacción anotada.',
        });
    }

    public function quitarRefaccion(PiezaProceso $paso, int $refaccion, \App\Services\Almacen\TomaDeRefacciones $toma): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        abort_if($paso->resuelto(), 422, 'Este proceso ya se cerró.');
        $r = $paso->refacciones()->findOrFail($refaccion);

        \Illuminate\Support\Facades\DB::transaction(function () use ($toma, $r) {
            $toma->devolver($r->origen, $r->refaccion_id, $r->cantidad);
            $r->delete();
        });

        return redirect(route('inventory.procesos.show', $paso).'#refacciones')
            ->with('status', $r->origen === 'inventario' ? 'Se quitó y regresó al inventario.' : 'Se quitó la refacción.');
    }

    /** Guardado automático de lo que se lleva (checklist, resumen, nota y fotos de hoy). */
    public function borrador(Request $request, PiezaProceso $paso): JsonResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $data = $request->validate(ColasDeProcesos::REGLAS_AVANCE);

        $razones = $this->colas->guardarBorrador(
            $paso,
            $data['checklist'] ?? [],
            $data['trabajo_realizado'] ?? null,
            $data['nota'] ?? null,
            $data['fotos_paths'] ?? []
        );

        if ($razones) {
            return response()->json(['ok' => false, 'message' => implode(' ', $razones)], 422);
        }

        return response()->json(['ok' => true, 'hora' => now()->timezone(config('agenda.timezone', 'America/Mexico_City'))->format('H:i')]);
    }

    /** Recibe un pedazo de una foto de avance o de cierre (sin límite de tamaño ni formato). */
    public function subirFotoChunk(Request $request, FotoPorPedazos $fotos): JsonResponse
    {
        $data = $request->validate(FotoPorPedazos::reglas());

        try {
            return response()->json($fotos->recibir(
                $request->file('chunk'),
                $data['upload_id'],
                (int) $data['index'],
                (int) $data['total'],
                $data['extension'],
            ));
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        }
    }

    /** Descarta un paso que al verlo de cerca no hacía falta. */
    public function omitir(Request $request, PiezaProceso $paso): RedirectResponse
    {
        abort_unless(ColasDeProcesos::leToca(auth()->user(), $paso), 403, 'Este proceso no está asignado a ti.');
        $data = $request->validate(ColasDeProcesos::REGLAS_OMITIR, ColasDeProcesos::MENSAJES_OMITIR);

        $this->ruta->omitir($paso, $data['motivo']);

        $pieza = $paso->pieza->refresh()->load('procesos');
        $falta = $pieza->faltaTexto();

        return redirect()->route('inventory.procesos.index')->with(
            'status',
            "{$pieza->codigo}: {$paso->nombre()} se descartó."
            .($falta ? " Sigue en {$falta}." : ' Ya está disponible para venta.')
        );
    }

    /** Manda una pieza a un proceso que no traía en su ruta. */
    public function agregar(Request $request, ProductoSerial $pieza): RedirectResponse
    {
        $data = $request->validate(ColasDeProcesos::reglasAgregar());

        $this->colas->agregar($pieza, $data['proceso'], $data['motivo'] ?? null);

        $nombre = PiezaProceso::PROCESOS[$data['proceso']];

        return back()->with('status', "{$pieza->codigo} se mandó a {$nombre}.");
    }

    /**
     * Corrige de un jalón toda la ruta de procesos de una pieza.
     *
     * Es para el caso típico: al dar la entrada se marcaron mal los procesos
     * (p. ej. solo mantenimiento y limpieza) y después se ve que también
     * faltaba hojalatería. Aquí se deja exactamente la lista correcta: se
     * agregan los que faltaban y se quitan los pendientes que sobran. Los
     * pasos que ya se hicieron NO se borran: son historia, se conservan.
     */
    public function definir(Request $request, ProductoSerial $pieza): RedirectResponse
    {
        $data = $request->validate(ColasDeProcesos::reglasDefinir());

        if ($razon = $this->colas->razonParaNoRedefinir($pieza)) {
            return back()->withErrors(['procesos' => $razon]);
        }

        $this->colas->redefinir($pieza, $data['procesos'] ?? []);

        $pieza->refresh()->load('procesos');
        $falta = $pieza->faltaTexto();

        $mensaje = "{$pieza->codigo}: procesos actualizados.";
        $mensaje .= $falta ? " Ahora falta: {$falta}." : ' Queda disponible para venta.';

        return back()->with('status', $mensaje);
    }
}
