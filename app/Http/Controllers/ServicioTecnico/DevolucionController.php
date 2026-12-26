<?php

namespace App\Http\Controllers\ServicioTecnico;

use App\Http\Controllers\Controller;
use App\Models\OrdenServicio;
use App\Services\ServicioTecnico\Devoluciones;
use App\Services\ServicioTecnico\OrdenesServicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DevolucionController extends Controller
{
    public function __construct(private readonly Devoluciones $devoluciones)
    {
    }

    public function venta(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate(['credito_dias' => ['nullable', 'integer', 'min:1', 'max:180']]);
        $venta = $this->devoluciones->generarVenta($orden, $request->user(), $d['credito_dias'] ?? null);

        return redirect(route('st.show', $orden).'#cobranza')->with('status', 'Venta '.$venta->folio.' lista. El cobro se registra en Cobranza como cualquier venta.');
    }

    public function sinCargos(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Escribe por qué no se cobra.']);
        $this->devoluciones->cerrarSinCargos($orden, $d['motivo'], $request->user());

        return redirect(route('st.show', $orden).'#cobranza')->with('status', 'La orden quedó sin cargos.');
    }

    public function entregar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate([
            'modalidad' => ['required', Rule::in(['instalaciones', 'paqueteria'])],
            'recibe_nombre' => ['nullable', 'string', 'max:160', 'required_if:modalidad,instalaciones'],
            'firma' => ['nullable', 'string', 'max:2000000'],
            'acuse' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:15360'],
            'paqueteria' => ['nullable', 'string', 'max:80', 'required_if:modalidad,paqueteria'],
            'guia' => ['nullable', 'string', 'max:80', 'required_if:modalidad,paqueteria'],
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:15360'],
            'con_saldo' => ['nullable', 'boolean'],
            // Sin reparar: queda constancia de cómo se regresa el equipo.
            'condicion' => [Rule::requiredIf((bool) $orden->sin_reparar), 'nullable', 'string', 'max:2000'],
        ], [
            'recibe_nombre.required_if' => 'Escribe quién recibe el equipo.',
            'paqueteria.required_if' => 'Escribe la paquetería.',
            'guia.required_if' => 'Escribe la guía.',
            'condicion.required' => 'Describe en qué condición se devuelve el equipo.',
        ]);

        if ($d['modalidad'] === 'paqueteria') {
            $this->devoluciones->enviar($orden, $d, $request->file('comprobante'), $request->user());
            $msg = 'Se registró el envío. Cuando llegue, confirma la entrega.';
        } else {
            $this->devoluciones->entregarEnInstalaciones($orden, $d, $request->file('acuse'), $request->user());
            $msg = 'Se registró la entrega con su acuse.';
        }

        return redirect(route('st.show', $orden).'#devolucion')->with('status', $msg);
    }

    public function confirmar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $request->validate(['acuse' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:15360']]);
        $this->devoluciones->confirmarEntrega($orden, $request->file('acuse'), $request->user());

        return redirect(route('st.show', $orden).'#devolucion')->with('status', 'Entrega confirmada.');
    }

    /** Comprobante de envío, acuse o firma de quien recibió. */
    public function archivo(Request $request, OrdenServicio $orden, string $cual)
    {
        $this->visible($request, $orden);
        $path = ['comprobante' => $orden->comprobante_envio_path, 'acuse' => $orden->acuse_path, 'firma' => $orden->recibe_firma_path][$cual] ?? null;
        abort_unless($path && Storage::disk(OrdenesServicio::DISCO)->exists($path), 404);

        return Storage::disk(OrdenesServicio::DISCO)->response($path);
    }

    private function visible(Request $request, OrdenServicio $orden): void
    {
        abort_unless($orden->visiblePara($request->user()), 403);
    }
}
