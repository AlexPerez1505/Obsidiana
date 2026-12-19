<?php

namespace App\Http\Controllers;

use App\Models\Cobro;
use App\Models\Venta;
use App\Models\VentaPago;
use App\Services\CalendarioPagos;
use App\Services\Ventas\CobrosDeVenta;
use App\Services\Ventas\OperacionRechazada;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Cobros de una venta: registrar lo que entró, con su evidencia, y emitir
 * el recibo correspondiente. Las reglas viven en CobrosDeVenta (las usa
 * también la API).
 */
class CobroController extends Controller
{
    public function __construct(
        private readonly CalendarioPagos $calendario,
        private readonly CobrosDeVenta $cobros,
    ) {
    }

    /** Pantalla de cobranza de una venta. */
    public function index(Venta $venta): View
    {
        $venta->load(['customer', 'seller', 'pagos.cobros', 'cobros.evidencias', 'cobros.parcialidad', 'cobros.aplicaciones.pago', 'bitacora.user']);

        return view('structure.commercial_management.cobros.index', [
            'venta' => $venta,
            'metodos' => Cobro::METODOS,
            'excedentePendiente' => $this->calendario->excedentePendiente($venta),
            'ivaCandidatas' => app(\App\Services\Ventas\IvaEnMensualidades::class)->candidatas($venta),
        ]);
    }

    public function store(Request $request, Venta $venta): RedirectResponse
    {
        if (! \App\Services\Ventas\ComprobantesDePago::puedeAprobar($request->user(), $venta)) {
            return back()->withErrors(['monto' => \App\Services\Ventas\ComprobantesDePago::soloValida($venta)]);
        }

        try {
            $this->cobros->asegurarCobrable($venta);
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        $data = $request->validate(CobrosDeVenta::reglasCobro($venta), CobrosDeVenta::MENSAJES_COBRO);
        // Pago dividido (efectivo + transferencia…): un solo cobro con su desglose.
        $data = \App\Support\FormasDePago::normalizar($data);

        // ¿Ya lo subió el vendedor? Entonces se aprueba ese, no se captura otro.
        $iguales = app(\App\Services\Ventas\ComprobantesDePago::class)->pendientesIguales($venta, (float) $data['monto']);
        if ($iguales->isNotEmpty() && ! $request->boolean('es_otro_pago')) {
            return back()->withInput()
                ->withErrors(['monto' => \App\Services\Ventas\ComprobantesDePago::avisoDuplicado($iguales)])
                ->with('cb_duplicado', true);
        }

        try {
            $r = $this->cobros->registrar($venta, $data, (array) $request->file('evidencias', []));
        } catch (OperacionRechazada $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('commercial.ventas.cobros.index', $venta)
            ->with('status', $r['mensaje']);
    }

    /** Corregir un cobro dentro de sus primeras 24 horas. */
    public function update(Request $request, Venta $venta, Cobro $cobro): RedirectResponse
    {
        abort_if($cobro->venta_id !== $venta->id, 404);

        if (! \App\Services\Ventas\ComprobantesDePago::puedeAprobar($request->user(), $venta)) {
            return back()->withErrors(['monto' => \App\Services\Ventas\ComprobantesDePago::soloValida($venta)]);
        }

        $data = $request->validate(CobrosDeVenta::reglasEdicion(), CobrosDeVenta::MENSAJES_COBRO);

        try {
            $mensaje = $this->cobros->editarCobro($venta, $cobro, $data, (array) $request->file('evidencias', []));
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Cancelar un cobro. Pasadas sus primeras 24 horas ya no se edita:
     * se cancela y se vuelve a capturar.
     */
    public function destroy(Venta $venta, Cobro $cobro): RedirectResponse
    {
        abort_if($cobro->venta_id !== $venta->id, 404);

        return back()->with('status', $this->cobros->cancelarCobro($venta, $cobro));
    }

    /** Recibo en PDF de un cobro. */
    public function recibo(Venta $venta, Cobro $cobro)
    {
        abort_if($cobro->venta_id !== $venta->id, 404);

        return $this->pdfRecibo($cobro);
    }

    /** Recorre el calendario para que empiece en otra fecha. */
    public function recorrer(Request $request, Venta $venta): RedirectResponse
    {
        $data = $request->validate([
            'nueva_fecha' => ['required', 'date'],
        ]);

        return back()->with('status', $this->cobros->recorrer($venta, Carbon::parse($data['nueva_fecha'])));
    }

    /** Cambia la fecha o el monto de una parcialidad concreta. */
    public function actualizarParcialidad(Request $request, Venta $venta, VentaPago $pago): RedirectResponse
    {
        abort_if($pago->venta_id !== $venta->id, 404);

        $data = $request->validate(CobrosDeVenta::REGLAS_PARCIALIDAD);

        try {
            return back()->with('status', $this->cobros->actualizarParcialidad($venta, $pago, $data));
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }
    }

    /** Reparte la diferencia entre las parcialidades sin cobrar. */
    public function rebalancear(Venta $venta): RedirectResponse
    {
        try {
            return back()->with('status', $this->cobros->rebalancear($venta));
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }
    }

    /** Agrega IVA (16 %) a lo que falta de las mensualidades elegidas de una venta sin IVA. */
    public function agregarIva(Request $request, Venta $venta, \App\Services\Ventas\IvaEnMensualidades $iva): RedirectResponse
    {
        $data = $request->validate(['pagos' => ['required', 'array', 'min:1'], 'pagos.*' => ['integer']],
            ['pagos.required' => 'Elige al menos una mensualidad.']);

        return back()->with('status', $iva->agregar($venta, $data['pagos'], $request->user()));
    }

    /** Quita el IVA agregado mientras no se haya cobrado. */
    public function quitarIva(Request $request, Venta $venta, \App\Services\Ventas\IvaEnMensualidades $iva): RedirectResponse
    {
        // pagos[] opcional: quitarlo solo de esa(s) mensualidad(es).
        $data = $request->validate(['pagos' => ['nullable', 'array'], 'pagos.*' => ['integer']]);

        return back()->with('status', $iva->quitar($venta, $request->user(), $data['pagos'] ?? null));
    }

    /** Reasigna a las parcialidades pendientes el excedente de abonos sueltos o que se pasaron de lo que les tocaba. */
    public function absorberExcedente(Venta $venta): RedirectResponse
    {
        return back()->with('status', $this->cobros->absorberExcedente($venta));
    }

    /** Agrega una parcialidad al final del plan. */
    public function agregarParcialidad(Request $request, Venta $venta): RedirectResponse
    {
        $data = $request->validate(CobrosDeVenta::REGLAS_PARCIALIDAD_NUEVA);

        try {
            $this->cobros->agregarParcialidad($venta, $data);
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Parcialidad agregada.');
    }

    /** Elimina una parcialidad, solo si no tiene dinero encima. */
    public function eliminarParcialidad(Request $request, Venta $venta, VentaPago $pago): RedirectResponse
    {
        abort_if($pago->venta_id !== $venta->id, 404);

        // auto: repartir entre los pagos sin cobros; manual: solo eliminar.
        $ajuste = $request->input('ajuste') === 'auto' ? 'auto' : 'manual';

        try {
            return back()->with('status', $this->cobros->eliminarParcialidad($venta, $pago, $ajuste));
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }
    }

    // ===================== Recibo compartido =====================

    /** Lo usa el panel, la consulta pública del cliente y la API. */
    public static function pdfRecibo(Cobro $cobro)
    {
        // items: el recibo dice qué se vendió, no solo cuánto se pagó.
        $cobro->load(['venta.customer', 'venta.seller', 'venta.items', 'venta.pagos', 'parcialidad', 'aplicaciones.pago', 'registradoPor']);

        $pdf = Pdf::loadView('structure.commercial_management.cobros.recibo', [
            'cobro' => $cobro,
        ])->setPaper('letter');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$cobro->folio}.pdf\"",
        ]);
    }
}
