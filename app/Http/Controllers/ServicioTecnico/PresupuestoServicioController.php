<?php

namespace App\Http\Controllers\ServicioTecnico;

use App\Http\Controllers\Controller;
use App\Models\OrdenServicio;
use App\Models\PresupuestoConcepto;
use App\Models\PresupuestoDecision;
use App\Models\PresupuestoServicio;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Services\ServicioTecnico\Presupuestos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PresupuestoServicioController extends Controller
{
    public function __construct(private readonly Presupuestos $presupuestos)
    {
    }

    /** Abre el borrador (base, versión nueva o trabajo adicional). */
    public function store(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $tipo = $request->input('tipo') === 'ampliacion' ? 'ampliacion' : 'base';
        $p = $this->presupuestos->nuevo($orden, $tipo, $request->user());

        return redirect(route('st.show', $orden).'#presupuesto-'.$p->id)->with('status', 'Borrador '.$p->folio.' listo: revisa precios y envíalo.');
    }

    public function update(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto): RedirectResponse
    {
        $this->dePresupuesto($request, $orden, $presupuesto);
        $d = $request->validate([
            'conceptos' => ['required', 'array', 'min:1', 'max:80'],
            'conceptos.*.categoria' => ['nullable', Rule::in(array_keys(PresupuestoConcepto::CATEGORIAS))],
            'conceptos.*.descripcion' => ['nullable', 'string', 'max:255'],
            'conceptos.*.cantidad' => ['nullable', 'numeric', 'min:0.01', 'max:99999'],
            'conceptos.*.precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'conceptos.*.costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'conceptos.*.refaccion_id' => ['nullable', 'integer', 'exists:refacciones,id'],
            'aplica_iva' => ['nullable', 'boolean'],
            'envio' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'vigencia_hasta' => ['required', 'date', 'after_or_equal:today'],
            'plazo_dias' => ['nullable', 'integer', 'min:1', 'max:365'],
            'condiciones' => ['nullable', 'string', 'max:5000'],
            'nota_cliente' => ['nullable', 'string', 'max:2000'],
        ], ['vigencia_hasta.after_or_equal' => 'La vigencia debe ser hoy o una fecha futura.']);

        // Sin permiso de costos, se conservan los que ya había (no se borran al guardar).
        if (! $request->user()->can('st.ver_costos')) {
            $previos = $presupuesto->conceptos->pluck('costo_unitario', 'descripcion');
            foreach ($d['conceptos'] as &$c) {
                $c['costo_unitario'] = $previos[$c['descripcion'] ?? ''] ?? null;
            }
            unset($c);
        }

        $p = $this->presupuestos->guardar($presupuesto, $d, $request->user());

        if ($request->boolean('enviar')) {
            $this->presupuestos->enviar($p, $request->user());

            return redirect(route('st.show', $orden).'#presupuesto-'.$p->id)
                ->with('status', 'Se envió '.$p->folio.' al cliente. Ya lo puede aprobar o rechazar desde su liga.');
        }

        return redirect(route('st.show', $orden).'#presupuesto-'.$p->id)->with('status', 'Se guardó el borrador. Todavía no lo ve el cliente.');
    }

    public function enviar(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto): RedirectResponse
    {
        $this->dePresupuesto($request, $orden, $presupuesto);
        $this->presupuestos->enviar($presupuesto, $request->user());

        return back()->with('status', 'Se envió '.$presupuesto->folio.' al cliente.');
    }

    public function descartar(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto): RedirectResponse
    {
        $this->dePresupuesto($request, $orden, $presupuesto);
        abort_unless($presupuesto->editable(), 422, 'Solo se descarta un borrador.');

        $folio = $presupuesto->folio;
        $presupuesto->delete();
        app(OrdenesServicio::class)->evento($orden, $request->user(), 'presupuesto_descartado', null, null, 'Se descartó el borrador '.$folio.'.');

        return back()->with('status', 'Se descartó el borrador '.$folio.'.');
    }

    /** Reabre un presupuesto enviado sin respuesta para editarlo completo. */
    public function reabrir(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto): RedirectResponse
    {
        $this->dePresupuesto($request, $orden, $presupuesto);
        $p = $this->presupuestos->reabrir($presupuesto, $request->user());

        return redirect()->to(route('st.show', $orden).'#presupuesto-'.$p->id)
            ->with('status', $p->folio.' quedó en borrador: corrige lo que haga falta y vuelve a enviarlo.');
    }

    /** El cliente autorizó por teléfono, correo, WhatsApp o en persona. */
    public function decision(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto): RedirectResponse
    {
        $this->dePresupuesto($request, $orden, $presupuesto);
        $d = $request->validate([
            'decision' => ['required', Rule::in([PresupuestoServicio::APROBADO, PresupuestoServicio::RECHAZADO])],
            'nombre' => ['required', 'string', 'max:160'],
            'canal' => ['required', Rule::in(array_keys(array_diff_key(PresupuestoDecision::CANALES, ['portal' => 1])))],
            'motivo' => ['nullable', 'string', 'max:2000', 'required_if:decision,rechazado'],
            'evidencia' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf,eml,msg,txt', 'max:15360'],
        ], [
            'nombre.required' => 'Escribe quién autorizó del lado del cliente.',
            'motivo.required_if' => 'Escribe el motivo del rechazo.',
            'evidencia.required' => 'Adjunta la evidencia (captura, correo o nota de la llamada).',
        ]);

        $this->presupuestos->decidir($presupuesto, $d['decision'], $d, $request->user(), $request->file('evidencia'), $request->ip(), $request->userAgent());

        return back()->with('status', $orden->fresh()->sin_reparar
            ? 'Se registró que el cliente no aprobó. El proceso terminó: solo falta devolver el equipo.'
            : 'Se registró la decisión del cliente con su evidencia.');
    }

    public function pdf(Request $request, OrdenServicio $orden, PresupuestoServicio $presupuesto)
    {
        $this->dePresupuesto($request, $orden, $presupuesto);

        return self::documento($presupuesto)->stream($presupuesto->folio.'.pdf');
    }

    public function evidencia(Request $request, OrdenServicio $orden, PresupuestoDecision $decision)
    {
        $this->visible($request, $orden);
        abort_unless($decision->presupuesto?->orden_servicio_id === $orden->id && $decision->evidencia_path, 404);

        return Storage::disk(OrdenesServicio::DISCO)->response($decision->evidencia_path);
    }

    /** El PDF del presupuesto: el mismo para el sistema y para el cliente (sin costos). */
    public static function documento(PresupuestoServicio $p)
    {
        $p->load(['conceptos', 'orden.customer', 'orden.contacto', 'orden.equipo', 'decision']);

        return Pdf::loadView('structure.servicio_tecnico.pdf.presupuesto', ['p' => $p, 'o' => $p->orden])->setPaper('letter');
    }

    private function dePresupuesto(Request $request, OrdenServicio $orden, PresupuestoServicio $p): void
    {
        $this->visible($request, $orden);
        abort_unless($p->orden_servicio_id === $orden->id, 404);
    }

    private function visible(Request $request, OrdenServicio $orden): void
    {
        abort_unless($orden->visiblePara($request->user()), 403);
    }
}
