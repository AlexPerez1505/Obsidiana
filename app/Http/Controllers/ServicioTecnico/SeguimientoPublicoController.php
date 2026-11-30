<?php

namespace App\Http\Controllers\ServicioTecnico;

use App\Http\Controllers\Controller;
use App\Models\OrdenServicio;
use App\Models\PresupuestoServicio;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Services\ServicioTecnico\Presupuestos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lo que ve el cliente desde su liga: el folio, el estado, lo que sigue, la
 * línea de tiempo, la evidencia marcada para compartir, sus documentos y,
 * cuando hay uno pendiente, el presupuesto para aprobar o rechazar. Sin
 * sesión: se entra por el UUID de la orden y solo se ve ESA orden. Nunca se
 * muestran notas internas, la falla técnica, costos ni nombres del taller.
 */
class SeguimientoPublicoController extends Controller
{
    public function __construct(private readonly Presupuestos $presupuestos)
    {
    }

    public function show(string $token): View
    {
        $o = $this->buscar($token);
        $this->presupuestos->revisarVencimientos($o);
        $o->refresh()->load(['customer', 'equipo', 'contacto', 'presupuestos.conceptos', 'presupuestos.decisiones']);

        return view('publico.servicio', [
            'o' => $o,
            'eventos' => $o->eventos()->where('publico', true)->get(),
            'fotos' => $o->evidencias()->where('publica', true)->get(),
            'mismoEnvio' => $o->delMismoEnvio(),
            // Lo que puede responder ahora, y lo que ya no (vencidos o sustituidos) como historial.
            'pendiente' => $o->presupuestos->first(fn ($p) => $p->respondible()),
            'enviados' => $o->presupuestos->where('estado', '!=', PresupuestoServicio::BORRADOR)->sortByDesc('id'),
        ]);
    }

    public function comprobante(string $token)
    {
        $o = $this->buscar($token);

        return OrdenServicioController::pdfComprobante($o)->stream('Recepcion-'.$o->folio.'.pdf');
    }

    public function evidencia(string $token, int $evidencia)
    {
        $o = $this->buscar($token);
        $e = $o->evidencias()->where('publica', true)->findOrFail($evidencia);

        return Storage::disk(OrdenesServicio::DISCO)->response($e->path, $e->nombre);
    }

    /** PDF de un presupuesto enviado (nunca un borrador). */
    public function presupuesto(string $token, int $presupuesto)
    {
        $o = $this->buscar($token);
        $p = $o->presupuestos()->where('estado', '!=', PresupuestoServicio::BORRADOR)->findOrFail($presupuesto);

        return PresupuestoServicioController::documento($p)->stream($p->folio.'.pdf');
    }

    public function decidir(Request $request, string $token, int $presupuesto): RedirectResponse
    {
        $o = $this->buscar($token);
        $p = $o->presupuestos()->where('estado', '!=', PresupuestoServicio::BORRADOR)->findOrFail($presupuesto);

        $d = $request->validate([
            'decision' => ['required', Rule::in([PresupuestoServicio::APROBADO, PresupuestoServicio::RECHAZADO])],
            'nombre' => ['required', 'string', 'max:160'],
            'motivo' => ['nullable', 'string', 'max:2000', 'required_if:decision,rechazado'],
            'acepto' => ['nullable', 'accepted_if:decision,aprobado'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'motivo.required_if' => 'Cuéntanos por qué lo rechazas.',
            'acepto.accepted_if' => 'Confirma que aceptas el presupuesto y sus condiciones.',
        ]);

        $this->presupuestos->decidir($p, $d['decision'], $d, null, null, $request->ip(), $request->userAgent());

        return redirect()->route('publico.servicio', $token)->with('status', $d['decision'] === PresupuestoServicio::APROBADO
            ? '¡Gracias! Registramos tu aprobación; comenzaremos el trabajo.'
            : 'Registramos tu respuesta. Te contactaremos para coordinar la devolución de tu equipo.');
    }

    public function reporte(string $token)
    {
        $o = $this->buscar($token);
        abort_unless($o->validada_en && ! $o->sin_reparar, 404);

        return ReparacionController::pdfReporte($o)->stream('Reporte-'.$o->folio.'.pdf');
    }

    private function buscar(string $token): OrdenServicio
    {
        return OrdenServicio::query()->where('public_token', $token)->firstOrFail();
    }
}
