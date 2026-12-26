<?php

namespace App\Services\ServicioTecnico;

use App\Models\OrdenServicio;
use App\Models\PresupuestoServicio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cierre de la orden: la venta (con los conceptos que el cliente aprobó, sin
 * recaptura y sin duplicados), o el cierre sin cargos; y la devolución del
 * equipo, en instalaciones con acuse o por paquetería con "enviado" aparte
 * de "entregado". El estado técnico, la devolución y la cobranza van aparte:
 * una orden puede estar "Entregada" con "Saldo pendiente" si hay crédito.
 */
class Devoluciones
{
    public function __construct(private readonly OrdenesServicio $ordenes)
    {
    }

    /* ---------------------------------- Venta --------------------------------- */

    /**
     * Genera la venta de la orden. Si ya existe, la regresa: reintentar o dar
     * doble clic nunca crea otra (además lo impide el índice único).
     */
    public function generarVenta(OrdenServicio $orden, User $quien, ?int $creditoDias = null): Venta
    {
        $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::LISTA_DEVOLUCION, OrdenServicio::ENTREGADA], true),
            'La venta se genera cuando la orden está lista para devolución.');
        $this->ordenes->exigir(! $orden->sin_cargos, 'Esta orden se cerró sin cargos.');

        try {
            return DB::transaction(function () use ($orden, $quien, $creditoDias) {
                $fresca = OrdenServicio::query()->lockForUpdate()->findOrFail($orden->id);
                $existente = Venta::query()->where('orden_servicio_id', $fresca->id)->first();
                if ($existente && ! $existente->cancelada()) {
                    return $existente;
                }
                if ($existente) {
                    // Una venta cancelada deja de estar ligada, para poder emitir la correcta.
                    $existente->forceFill(['orden_servicio_id' => null])->save();
                    $this->ordenes->evento($fresca, $quien, 'venta_desligada', null, null, 'La venta '.$existente->folio.' estaba cancelada: se desligó para emitir una nueva.');
                }

                [$renglones, $subtotal, $iva] = $this->conceptos($fresca);
                $this->ordenes->exigir($renglones !== [], $fresca->sin_reparar
                    ? 'No hay cargos que cobrar (no se aceptó cargo de diagnóstico al recibirlo): usa «Cerrar sin cargos».'
                    : 'No hay presupuesto aprobado que pasar a la venta.');

                $equipo = $fresca->equipo;
                $venta = new Venta();
                $venta->forceFill([
                    'folio' => Venta::siguienteFolio(),
                    'customer_id' => $fresca->customer_id,
                    'seller_id' => $quien->id,
                    'orden_servicio_id' => $fresca->id,
                    'modalidad' => 'contado',
                    'aplica_iva' => $iva > 0,
                    'subtotal' => $subtotal,
                    'iva_monto' => $iva,
                    'total' => $subtotal + $iva,
                    'total_contrato' => $subtotal + $iva,
                    'nota_cliente' => 'Servicio técnico '.$fresca->folio.' · '.$fresca->equipoTexto(),
                    'estado' => 'borrador',
                ])->save();

                foreach ($renglones as $i => $r) {
                    $venta->items()->create($r + ['tipo_item' => 'servicio', 'modelo' => $equipo?->modelo, 'marca' => $equipo?->marca, 'orden' => $i]);
                }

                $fresca->update([
                    'credito_dias' => $creditoDias ?: null,
                    'vence_cobro' => $creditoDias ? today()->addDays($creditoDias) : null,
                ]);
                $this->ordenes->evento($fresca, $quien, 'venta_generada', null, null,
                    'Se generó la venta '.$venta->folio.' por $'.number_format((float) $venta->total, 2)
                    .($creditoDias ? ' a '.$creditoDias.' días de crédito.' : ' de contado.'), false, ['venta_id' => $venta->id]);
                $this->ordenes->evento($fresca, null, 'documento_venta', null, null, 'Tu documento de venta '.$venta->folio.' ya está disponible.', true);

                return $venta;
            });
        } catch (UniqueConstraintViolationException) {
            // Dos personas a la vez: gana la primera; a la segunda se le regresa esa misma venta.
            return Venta::query()->where('orden_servicio_id', $orden->id)->firstOrFail();
        }
    }

    /**
     * Los renglones de la venta: lo aprobado (presupuesto base + trabajos
     * adicionales) o, si se devuelve sin reparar, solo el cargo de
     * diagnóstico que el cliente aceptó al dejar el equipo.
     *
     * @return array{0: array<int, array>, 1: float, 2: float}
     */
    public function conceptos(OrdenServicio $orden): array
    {
        if ($orden->sin_reparar) {
            if (! $orden->acepta_cargo_diagnostico || (float) $orden->cargo_diagnostico <= 0) {
                return [[], 0.0, 0.0];
            }
            $total = (float) $orden->cargo_diagnostico; // se acordó con IVA incluido
            $subtotal = round($total / 1.16, 2);

            return [[['nombre' => 'Diagnóstico técnico (equipo devuelto sin reparar)', 'cantidad' => 1, 'precio_unitario' => $subtotal]], $subtotal, round($total - $subtotal, 2)];
        }

        $aprobados = collect();
        if ($base = $orden->presupuestoAprobado()) {
            $aprobados->push($base);
        }
        $aprobados = $aprobados->merge($orden->presupuestos()->where('tipo', 'ampliacion')->where('estado', PresupuestoServicio::APROBADO)->orderBy('id')->get());

        $renglones = [];
        $subtotal = 0.0;
        $iva = 0.0;
        foreach ($aprobados as $p) {
            foreach ($p->conceptos as $c) {
                $cant = (float) $c->cantidad;
                $entera = abs($cant - round($cant)) < 0.0001;
                $renglones[] = [
                    'nombre' => ($p->esAmpliacion() ? '[Adicional] ' : '').$c->descripcion.($entera ? '' : ' ('.rtrim(rtrim(number_format($cant, 2), '0'), '.').')'),
                    'cantidad' => $entera ? (int) round($cant) : 1,
                    'precio_unitario' => $entera ? (float) $c->precio_unitario : (float) $c->importe,
                ];
            }
            $subtotal += (float) $p->subtotal;
            $iva += (float) $p->iva;
        }

        return [$renglones, round($subtotal, 2), round($iva, 2)];
    }

    public function cerrarSinCargos(OrdenServicio $orden, string $motivo, User $quien): OrdenServicio
    {
        $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::LISTA_DEVOLUCION, OrdenServicio::ENTREGADA], true), 'La orden aún no está lista para devolución.');
        $this->ordenes->exigir(! $orden->ventaVigente(), 'Esta orden ya tiene la venta '.$orden->venta?->folio.': cancélala en Ventas si no procede cobrar.');

        DB::transaction(function () use ($orden, $motivo, $quien) {
            $orden->update(['sin_cargos' => true, 'motivo_sin_cargos' => $motivo]);
            $this->ordenes->evento($orden, $quien, 'sin_cargos', null, null, 'Se cerró sin cargos. Motivo: '.$motivo);
            $this->ordenes->evento($orden, null, 'sin_cargos_cliente', null, null, 'Este servicio no tiene cargos para ti.', true);
        });

        return $orden->fresh();
    }

    /* -------------------------------- Devolución ------------------------------ */

    /** Lo que falta para poder entregar o enviar (vacío = se puede). */
    public function faltaParaEntregar(OrdenServicio $orden, User $quien, bool $conSaldo = false): array
    {
        $falta = [];
        if ($orden->estado !== OrdenServicio::LISTA_DEVOLUCION) {
            $falta[] = 'que la orden esté lista para devolución';
        }
        $venta = $orden->ventaVigente();
        if (! $venta && ! $orden->sin_cargos) {
            $falta[] = 'generar la venta o cerrar sin cargos';
        }
        if ($venta && $venta->saldo() > 0 && ! $orden->credito_dias && ! ($conSaldo && $quien->can('st.entregar_con_saldo'))) {
            $falta[] = 'cobrar el saldo de $'.number_format($venta->saldo(), 2).' (o que alguien con permiso autorice entregar con saldo)';
        }

        return $falta;
    }

    /** Por paquetería: queda "Enviado" hasta que se confirme que llegó. */
    public function enviar(OrdenServicio $orden, array $d, ?UploadedFile $comprobante, User $quien): OrdenServicio
    {
        $this->ordenes->exigir($orden->estado_entrega === 'pendiente', 'El equipo ya se envió o entregó.');
        $falta = $this->faltaParaEntregar($orden, $quien, (bool) ($d['con_saldo'] ?? false));
        $this->ordenes->exigir(! $falta, 'Antes de enviar falta: '.implode(', ', $falta).'.');

        $path = $comprobante ? $this->guardar($orden, $comprobante, 'comprobante-envio') : null;
        $conSaldo = $orden->saldo() > 0;

        DB::transaction(function () use ($orden, $d, $path, $quien, $conSaldo) {
            $orden->update([
                'entrega_modalidad' => 'paqueteria',
                'condicion_devolucion' => $d['condicion'] ?? $orden->condicion_devolucion,
                'paqueteria_salida' => $d['paqueteria'],
                'guia_salida' => Str::upper(trim($d['guia'])),
                'enviada_en' => now(),
                'comprobante_envio_path' => $path,
                'estado_entrega' => 'enviado',
                'entregada_con_saldo' => $conSaldo,
                'siguiente_paso' => 'Tu equipo va en camino por '.$d['paqueteria'].' con la guía '.Str::upper(trim($d['guia'])).'.',
                'actualizada_cliente_en' => now(),
            ]);
            $this->ordenes->evento($orden, $quien, 'enviada', null, null,
                'Enviamos tu equipo por '.$d['paqueteria'].' con la guía '.Str::upper(trim($d['guia'])).'.', true,
                ['con_saldo' => $conSaldo]);
        });

        $this->ordenes->avisarCliente($orden->fresh(), 'enviado');

        return $orden->fresh();
    }

    /** Confirma que el envío llegó (con el acuse de la paquetería, si lo hay). */
    public function confirmarEntrega(OrdenServicio $orden, ?UploadedFile $acuse, User $quien): OrdenServicio
    {
        $this->ordenes->exigir($orden->estado_entrega === 'enviado', 'Primero registra el envío.');
        $path = $acuse ? $this->guardar($orden, $acuse, 'acuse') : null;

        DB::transaction(function () use ($orden, $path, $quien) {
            $orden->update([
                'estado' => OrdenServicio::ENTREGADA, 'estado_entrega' => 'entregado', 'entregada_en' => now(), 'entregada_por' => $quien->id,
                'acuse_path' => $path ?? $orden->acuse_path, 'siguiente_paso' => null, 'actualizada_cliente_en' => now(),
            ]);
            $this->ordenes->evento($orden, $quien, 'entregada', OrdenServicio::LISTA_DEVOLUCION, OrdenServicio::ENTREGADA,
                'La paquetería entregó tu equipo.', true);
        });

        return $orden->fresh();
    }

    /** En instalaciones: quién recibe, con firma (o acuse escaneado). */
    public function entregarEnInstalaciones(OrdenServicio $orden, array $d, ?UploadedFile $acuse, User $quien): OrdenServicio
    {
        $this->ordenes->exigir($orden->estado_entrega === 'pendiente', 'El equipo ya se envió o entregó.');
        $falta = $this->faltaParaEntregar($orden, $quien, (bool) ($d['con_saldo'] ?? false));
        $this->ordenes->exigir(! $falta, 'Antes de entregar falta: '.implode(', ', $falta).'.');

        $firma = $this->firma($orden, $d['firma'] ?? null);
        $this->ordenes->exigir((bool) ($firma || $acuse), 'Pide la firma de quien recibe (o sube el acuse firmado).', 'firma');
        $acusePath = $acuse ? $this->guardar($orden, $acuse, 'acuse') : null;
        $conSaldo = $orden->saldo() > 0;

        DB::transaction(function () use ($orden, $d, $firma, $acusePath, $quien, $conSaldo) {
            $orden->update([
                'estado' => OrdenServicio::ENTREGADA, 'estado_entrega' => 'entregado', 'entrega_modalidad' => 'instalaciones',
                'condicion_devolucion' => $d['condicion'] ?? $orden->condicion_devolucion,
                'recibe_nombre' => $d['recibe_nombre'], 'recibe_firma_path' => $firma, 'acuse_path' => $acusePath,
                'entregada_en' => now(), 'entregada_por' => $quien->id, 'entregada_con_saldo' => $conSaldo,
                'siguiente_paso' => null, 'actualizada_cliente_en' => now(),
            ]);
            $this->ordenes->evento($orden, $quien, 'entregada', OrdenServicio::LISTA_DEVOLUCION, OrdenServicio::ENTREGADA,
                'Entregamos tu equipo a '.$d['recibe_nombre'].' en nuestras instalaciones.', true, ['con_saldo' => $conSaldo]);
            if ($conSaldo) {
                $this->ordenes->evento($orden, $quien, 'entregada_con_saldo', null, null,
                    'Se entregó con saldo pendiente de $'.number_format($orden->saldo(), 2).($orden->credito_dias ? ' (crédito a '.$orden->credito_dias.' días).' : ' (autorizado por '.$quien->name.').'));
            }
        });

        $this->ordenes->avisarCliente($orden->fresh(), 'entregado');

        return $orden->fresh();
    }

    private function guardar(OrdenServicio $orden, UploadedFile $archivo, string $nombre): string
    {
        $ext = strtolower($archivo->getClientOriginalExtension() ?: 'bin');

        return $archivo->storeAs('servicio-tecnico/'.$orden->id, $nombre.'-'.Str::uuid().'.'.$ext, OrdenesServicio::DISCO);
    }

    private function firma(OrdenServicio $orden, ?string $dataUri): ?string
    {
        if (! $dataUri || ! preg_match('/^data:image\/png;base64,(.+)$/', $dataUri, $m)) {
            return null;
        }
        $png = base64_decode($m[1], true);
        if (! $png || strlen($png) < 200) {
            return null;
        }
        $path = 'servicio-tecnico/'.$orden->id.'/firma-recibe-'.Str::uuid().'.png';
        Storage::disk(OrdenesServicio::DISCO)->put($path, $png);

        return $path;
    }
}
