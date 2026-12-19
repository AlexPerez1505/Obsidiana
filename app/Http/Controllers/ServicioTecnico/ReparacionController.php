<?php

namespace App\Http\Controllers\ServicioTecnico;

use App\Http\Controllers\Controller;
use App\Models\CriterioValidacion;
use App\Models\EquipmentType;
use App\Models\OrdenServicio;
use App\Models\OrdenServicioTrabajo;
use App\Models\OrdenServicioValidacion;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Services\ServicioTecnico\Reparaciones;
use App\Support\LogoPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReparacionController extends Controller
{
    public function __construct(private readonly Reparaciones $reparaciones)
    {
    }

    /* ------------------------------ Reparación ------------------------------ */

    public function iniciar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $this->reparaciones->iniciar($orden, $request->user());

        return back()->with('status', 'Reparación iniciada. El cliente ya lo ve en su seguimiento.');
    }

    public function trabajo(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->input('tipo') === 'refaccion'
            ? $request->validate(['tipo' => ['required']] + \App\Services\Almacen\TomaDeRefacciones::reglas(), \App\Services\Almacen\TomaDeRefacciones::MENSAJES)
            : $request->validate([
                'tipo' => ['required', Rule::in(['trabajo', 'refaccion'])],
                'descripcion' => ['required', 'string', 'max:500'],
            ], ['descripcion.required' => 'Describe el trabajo.']);

        $this->reparaciones->registrar($orden, $d, $request->user());

        $aviso = match ($d['origen'] ?? null) {
            'inventario' => 'Refacción tomada: ya se descontó del inventario.',
            'comprar' => 'Refacción anotada para comprar. Sale en «Por comprar» de Refacciones.',
            'fuera' => 'Refacción anotada.',
            default => 'Se registró el trabajo.',
        };

        return redirect(route('st.show', $orden).'#reparacion')->with('status', $aviso);
    }

    public function quitarTrabajo(Request $request, OrdenServicio $orden, OrdenServicioTrabajo $trabajo): RedirectResponse
    {
        $this->visible($request, $orden);
        abort_unless($trabajo->orden_servicio_id === $orden->id, 404);
        $this->reparaciones->quitar($trabajo, $request->user());

        return redirect(route('st.show', $orden).'#reparacion')->with('status', 'Se quitó del registro.');
    }

    public function esperar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate([
            'motivo' => ['required', 'string', 'max:500'],
            'fecha_estimada' => ['nullable', 'date', 'after_or_equal:today'],
            'mensaje_cliente' => ['nullable', 'string', 'max:500'],
        ], ['motivo.required' => 'Escribe qué refacción falta y por qué.']);

        $this->reparaciones->esperarRefaccion($orden, $d, $request->user());

        return back()->with('status', 'La orden quedó en espera de refacción y se le avisó al cliente.');
    }

    public function reanudar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $this->reparaciones->reanudar($orden, $request->user());

        return back()->with('status', 'Se reanudó la reparación.');
    }

    public function aValidacion(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $this->reparaciones->enviarAValidacion($orden, $request->user());

        return back()->with('status', 'Se mandó a validación técnica. Ya le llegó el aviso a quien valida.');
    }

    /* ------------------------------ Validación ------------------------------ */

    public function cola(Request $request): View
    {
        $ordenes = OrdenServicio::query()->where('estado', OrdenServicio::EN_VALIDACION)
            ->with(['customer', 'equipo', 'ingeniero'])->orderBy('validacion_solicitada_en')->get();

        return view('structure.servicio_tecnico.validacion', ['ordenes' => $ordenes]);
    }

    public function validar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $d = $request->validate([
            'pruebas' => ['required', 'array', 'min:1', 'max:80'],
            'pruebas.*.prueba' => ['nullable', 'string', 'max:200'],
            'pruebas.*.resultado' => ['nullable', Rule::in(['ok', 'falla', 'na'])],
            'pruebas.*.observacion' => ['nullable', 'string', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:3000'],
            'garantia_dias' => ['nullable', 'integer', 'min:0', 'max:1095'],
            'firma' => ['nullable', 'string', 'max:2000000'],
            'usar_firma_registrada' => ['nullable', 'boolean'],
        ]);

        $orden = $this->reparaciones->validar($orden, $d, $request->user());

        return redirect()->route('st.show', $orden)->with('status', $orden->estado === OrdenServicio::LISTA_DEVOLUCION
            ? 'Validación aprobada: el equipo quedó listo para devolución y se generó el reporte de servicio.'
            : 'La validación no pasó: la orden regresó al ingeniero con tus observaciones.');
    }

    public function firma(Request $request, OrdenServicio $orden, OrdenServicioValidacion $validacion)
    {
        $this->visible($request, $orden);
        abort_unless($validacion->orden_servicio_id === $orden->id && $validacion->firma_path, 404);

        return Storage::disk(OrdenesServicio::DISCO)->response($validacion->firma_path);
    }

    public function sinReparar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate([
            'motivo' => ['required', 'string', 'max:1000'],
            'condicion' => ['required', 'string', 'max:2000'],
        ], ['motivo.required' => 'Escribe el motivo.', 'condicion.required' => 'Describe en qué condición se devuelve el equipo.']);

        $this->reparaciones->devolverSinReparar($orden, $d, $request->user());

        return back()->with('status', 'Quedó lista para devolverse sin reparar. Se le avisó al cliente.');
    }

    public function reporte(Request $request, OrdenServicio $orden)
    {
        $this->visible($request, $orden);
        abort_unless((bool) $orden->validada_en, 404);

        return self::pdfReporte($orden)->stream('Reporte-'.$orden->folio.'.pdf');
    }

    /** Reporte de servicio: diagnóstico, trabajo realizado, refacciones, pruebas de salida y garantía. */
    public static function pdfReporte(OrdenServicio $orden)
    {
        $orden->load(['customer', 'contacto', 'equipo', 'ingeniero', 'validador', 'trabajos', 'validaciones.pruebas', 'presupuestos']);
        $validacion = $orden->validaciones->firstWhere('resultado', 'aprobada');
        $firma = null;
        if ($validacion?->firma_path && Storage::disk(OrdenesServicio::DISCO)->exists($validacion->firma_path)) {
            $firma = 'data:image/png;base64,'.base64_encode(Storage::disk(OrdenesServicio::DISCO)->get($validacion->firma_path));
        }

        return Pdf::loadView('structure.servicio_tecnico.pdf.reporte', [
            'o' => $orden,
            'validacion' => $validacion,
            'firma' => $firma,
            'logo' => LogoPdf::dataUri(),
        ])->setPaper('letter');
    }

    /* ------------------------------- Criterios ------------------------------ */

    public function criterios(): View
    {
        return view('structure.servicio_tecnico.criterios', [
            'criterios' => CriterioValidacion::query()->with('tipo')->orderByRaw('equipment_type_id IS NULL DESC')
                ->orderBy('equipment_type_id')->orderBy('orden')->get()->groupBy(fn ($c) => $c->tipo?->name ?? 'Todos los equipos'),
            'tipos' => EquipmentType::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function guardarCriterio(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'equipment_type_id' => ['nullable', 'exists:equipment_types,id'],
            'criterio' => ['required', 'string', 'max:200'],
        ], ['criterio.required' => 'Escribe la prueba que se exige.']);

        $orden = (int) CriterioValidacion::query()->where('equipment_type_id', $d['equipment_type_id'] ?? null)->max('orden') + 1;
        CriterioValidacion::create($d + ['orden' => $orden, 'activo' => true]);

        return back()->with('status', 'Se agregó el criterio.');
    }

    public function alternarCriterio(CriterioValidacion $criterio): RedirectResponse
    {
        $criterio->update(['activo' => ! $criterio->activo]);

        return back()->with('status', $criterio->activo ? 'Criterio activo de nuevo.' : 'Criterio desactivado: ya no se pide en validaciones nuevas.');
    }

    private function visible(Request $request, OrdenServicio $orden): void
    {
        abort_unless($orden->visiblePara($request->user()), 403);
    }
}
