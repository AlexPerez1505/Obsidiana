<?php

namespace App\Services\Ventas;

use App\Models\Cobro;
use App\Models\Venta;
use App\Models\VentaBitacora;
use App\Models\VentaPago;
use App\Services\CalendarioPagos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Cobranza de una venta: registrar lo que entró (con su evidencia),
 * cancelar un cobro y ajustar el plan de pagos.
 *
 * Vivía dentro de CobroController; se sacó aquí para que la web y la API
 * apliquen el dinero exactamente igual. El reparto de un cobro entre las
 * parcialidades lo sigue haciendo CalendarioPagos; aquí se arman las
 * reglas, la bitácora y el mensaje que ve el usuario.
 */
class CobrosDeVenta
{
    /** Carpeta del disco public donde quedan las evidencias. */
    public const CARPETA = 'cobros';

    public const MENSAJES_COBRO = [
        ...\App\Support\FormasDePago::MENSAJES,
        'monto.min' => 'El monto debe ser mayor a cero.',
        'evidencias.*.mimes' => 'La evidencia debe ser una imagen o un PDF.',
        'evidencias.required' => 'Sube el comprobante del pago (en efectivo, la foto del recibo): sin comprobante no se puede registrar.',
        'evidencias.min' => 'Sube el comprobante del pago (en efectivo, la foto del recibo): sin comprobante no se puede registrar.',
    ];

    public const REGLAS_PARCIALIDAD_NUEVA = [
        'nombre' => ['required', 'string', 'max:255'],
        'fecha' => ['required', 'date'],
        'monto' => ['required', 'numeric', 'min:0.01'],
    ];

    public const REGLAS_PARCIALIDAD = [
        'fecha' => ['required', 'date'],
        'monto' => ['required', 'numeric', 'min:0'],
    ];

    public function __construct(private readonly CalendarioPagos $calendario)
    {
    }

    /** Lo que se pide para registrar un cobro de esta venta. */
    public static function reglasCobro(Venta $venta): array
    {
        return [
            'venta_pago_id' => ['nullable', Rule::exists('venta_pagos', 'id')->where('venta_id', $venta->id)],
            'fecha' => ['required', 'date'],
            'monto' => ['required_without:formas', 'nullable', 'numeric', 'min:0.01'],
            // Una forma, o varias en "formas" (pago dividido: ej. efectivo + transferencia).
            'metodo' => \App\Support\FormasDePago::reglaMetodo(),
            'referencia' => ['nullable', 'string', 'max:255'],
            'nota' => ['nullable', 'string', 'max:255'],
            // Sin comprobante no se registra ningún pago.
            'evidencias' => ['required', 'array', 'min:1', 'max:5'],
            'evidencias.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf'],
            ...\App\Support\FormasDePago::reglas(),
        ];
    }

    /** Una venta cancelada ya no recibe cobros (se revisa antes de validar). */
    public function asegurarCobrable(Venta $venta): void
    {
        if ($venta->cancelada()) {
            throw OperacionRechazada::conflicto('Esta venta está cancelada: no se le pueden registrar cobros.', 'monto');
        }
    }

    /**
     * Registra el cobro con sus evidencias y lo aplica al calendario.
     *
     * @param  array<int, UploadedFile>  $evidencias
     * @return array{cobro: Cobro, aplicacion: array, mensaje: string}
     */
    public function registrar(Venta $venta, array $data, array $evidencias = []): array
    {
        $this->asegurarCobrable($venta);

        // Pago dividido en varias formas → un solo cobro con su desglose.
        $data = \App\Support\FormasDePago::normalizar($data);

        // No se acepta cobrar de más: sería un descuadre imposible de explicar.
        if ($data['monto'] > $venta->saldo() + 0.009) {
            throw OperacionRechazada::datoInvalido(
                'monto',
                'El monto supera el saldo pendiente ($' . number_format($venta->saldo(), 2) . ').'
            );
        }

        [$cobro, $aplicacion] = DB::transaction(function () use ($evidencias, $venta, $data) {
            $cobro = Cobro::create([
                'venta_id' => $venta->id,
                'venta_pago_id' => $data['venta_pago_id'] ?? null,
                'folio' => Cobro::siguienteFolio(),
                'fecha' => $data['fecha'],
                'monto' => $data['monto'],
                'metodo' => $data['metodo'],
                'referencia' => $data['referencia'] ?? null,
                'desglose' => $data['desglose'] ?? null,
                'nota' => $data['nota'] ?? null,
                'registrado_por' => auth()->id(),
            ]);

            foreach ($evidencias as $archivo) {
                $cobro->evidencias()->create([
                    'archivo' => $archivo->store(self::CARPETA, 'public'),
                    'nombre' => $archivo->getClientOriginalName(),
                ]);
            }

            VentaBitacora::registrar(
                $venta,
                'cobro_registrado',
                "Cobro {$cobro->folio} por \$" . number_format((float) $cobro->monto, 2) . ' (' . $cobro->metodoLabel() . ')',
                ['cobro_id' => $cobro->id, 'monto' => (float) $cobro->monto]
            );

            $venta->load(['pagos.cobros', 'cobros']);

            /*
            | El cobro se queda como UN solo recibo por lo que el cliente pagó.
            | Se aplica en orden a los pagos pendientes (empezando por el que
            | se eligió, si se eligió uno) sin partir el cobro ni cambiar los
            | montos del calendario: $1,000 sobre tres pagos de $533 deja el
            | primero liquidado, el segundo con $467 abonados (restan $66) y
            | el tercero intacto. El recibo lo detalla.
            */
            return [$cobro, $this->calendario->aplicar($venta, $cobro, $data['venta_pago_id'] ?? null)];
        });

        $aviso = '';
        if (count($aplicacion['lineas']) > 1) {
            $aviso = ' Se aplicó a ' . count($aplicacion['lineas']) . ' pagos: ' . collect($aplicacion['lineas'])
                ->map(fn ($l) => $l['pago']->nombre . ' $' . number_format($l['monto'], 2) . ($l['liquida'] ? ' (liquidado)' : ' (restan $' . number_format($l['resta'], 2) . ')'))
                ->implode(', ') . '.';
        } elseif (count($aplicacion['lineas']) === 1 && ! $aplicacion['lineas'][0]['liquida']) {
            $aviso = ' Pago parcial: a ' . $aplicacion['lineas'][0]['pago']->nombre . ' le restan $' . number_format($aplicacion['lineas'][0]['resta'], 2) . '.';
        }
        if ($aplicacion['sin_aplicar'] > 0.009) {
            $aviso .= ' Quedaron $' . number_format($aplicacion['sin_aplicar'], 2) . ' sin aplicar a ningún pago del calendario.';
        }

        return [
            'cobro' => $cobro,
            'aplicacion' => $aplicacion,
            'mensaje' => 'Cobro registrado correctamente.' . $aviso,
        ];
    }

    /** Lo que se pide para editar un cobro (los comprobantes nuevos son opcionales). */
    public static function reglasEdicion(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'metodo' => ['required', 'string', Rule::in([...array_keys(Cobro::METODOS), 'dividido'])],
            'referencia' => ['nullable', 'string', 'max:255'],
            'nota' => ['nullable', 'string', 'max:255'],
            'evidencias' => ['nullable', 'array', 'max:5'],
            'evidencias.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf'],
            // Comprobantes que ya tenía y se quitan (siempre debe quedar uno).
            'quitar_evidencias' => ['nullable', 'array'],
            'quitar_evidencias.*' => ['integer'],
        ];
    }

    /**
     * Corrige un cobro dentro de sus primeras 24 horas. Conserva el folio;
     * si cambia el monto, se vuelve a repartir entre los pagos del calendario.
     * La bitácora guarda qué había antes.
     *
     * @param  array<int, UploadedFile>  $evidencias  comprobantes que se agregan
     */
    public function editarCobro(Venta $venta, Cobro $cobro, array $data, array $evidencias = []): string
    {
        if (! $cobro->editable()) {
            throw OperacionRechazada::conflicto(
                'Ya pasaron las '.Cobro::HORAS_EDICION.' horas para editar el cobro '.$cobro->folio.'. Si hay un error, cancélalo y regístralo de nuevo.',
                'monto'
            );
        }
        $this->asegurarCobrable($venta);

        $monto = round((float) $data['monto'], 2);
        $montoAntes = round((float) $cobro->monto, 2);

        // Lo que se puede cobrar es el saldo más lo que ya traía este mismo cobro.
        $venta->load(['pagos.cobros', 'cobros']);
        $tope = round($venta->saldo() + $montoAntes, 2);
        if ($monto > $tope + 0.009) {
            throw OperacionRechazada::datoInvalido('monto', 'El monto supera lo que debe la venta ($'.number_format($tope, 2).').');
        }

        // "Dividido" solo se conserva si el monto no cambió (el desglose suma ese monto).
        if ($data['metodo'] === 'dividido') {
            if (! $cobro->desglose || abs($monto - $montoAntes) > 0.009) {
                throw OperacionRechazada::datoInvalido('metodo', 'Al cambiar el monto de un pago dividido elige una sola forma de pago.');
            }
            $metodo = $cobro->metodo;
            $desglose = $cobro->desglose;
        } else {
            $metodo = $data['metodo'];
            $desglose = null;
        }

        // Comprobantes a quitar: solo los de este cobro, y siempre queda al menos uno.
        $quitar = $cobro->evidencias()->whereIn('id', array_map('intval', (array) ($data['quitar_evidencias'] ?? [])))->get();
        if ($quitar->isNotEmpty() && $cobro->evidencias()->count() - $quitar->count() + count($evidencias) < 1) {
            throw OperacionRechazada::datoInvalido('evidencias', 'Debe quedar al menos un comprobante del pago: agrega otro antes de quitar el que tiene.');
        }

        $antes = [
            'fecha' => $cobro->fecha?->format('d/m/Y'),
            'monto' => $montoAntes,
            'metodo' => $cobro->metodoLabel(),
            'referencia' => $cobro->referencia,
            'nota' => $cobro->nota,
        ];

        DB::transaction(function () use ($venta, $cobro, $data, $evidencias, $quitar, $monto, $montoAntes, $metodo, $desglose, $antes) {
            $desde = $cobro->venta_pago_id;

            $cobro->fill([
                'fecha' => $data['fecha'],
                'monto' => $monto,
                'metodo' => $metodo,
                'desglose' => $desglose,
                'referencia' => $data['referencia'] ?? null,
                'nota' => $data['nota'] ?? null,
            ])->save();

            foreach ($evidencias as $archivo) {
                $cobro->evidencias()->create([
                    'archivo' => $archivo->store(self::CARPETA, 'public'),
                    'nombre' => $archivo->getClientOriginalName(),
                ]);
            }

            foreach ($quitar as $ev) {
                if (Storage::disk('public')->exists($ev->archivo)) {
                    Storage::disk('public')->delete($ev->archivo);
                }
                $ev->delete();
            }

            $cambios = [];
            $despues = [
                'fecha' => $cobro->fecha?->format('d/m/Y'),
                'monto' => $monto,
                'metodo' => $cobro->metodoLabel(),
                'referencia' => $cobro->referencia,
                'nota' => $cobro->nota,
            ];
            $nombres = ['fecha' => 'fecha', 'monto' => 'monto', 'metodo' => 'método', 'referencia' => 'referencia', 'nota' => 'nota'];
            foreach ($nombres as $k => $nombre) {
                if ((string) $antes[$k] !== (string) $despues[$k]) {
                    $fmt = fn ($v) => $k === 'monto' ? '$'.number_format((float) $v, 2) : ($v === null || $v === '' ? '(vacío)' : $v);
                    $cambios[] = "{$nombre}: {$fmt($antes[$k])} → {$fmt($despues[$k])}";
                }
            }
            if ($evidencias) {
                $cambios[] = count($evidencias).' comprobante(s) agregado(s)';
            }
            if ($quitar->isNotEmpty()) {
                $cambios[] = $quitar->count().' comprobante(s) quitado(s): '.$quitar->map(fn ($e) => $e->nombre ?: basename($e->archivo))->implode(', ');
            }

            VentaBitacora::registrar(
                $venta,
                'cobro_editado',
                "Se editó el cobro {$cobro->folio}".($cambios ? ': '.implode('; ', $cambios) : ' (sin cambios)'),
                ['cobro_id' => $cobro->id, 'antes' => $antes, 'despues' => $despues]
            );

            // Otro monto: se quita cómo estaba repartido y se reparte de nuevo.
            if (abs($monto - $montoAntes) > 0.009) {
                $cobro->aplicaciones()->delete();
                $cobro->unsetRelation('aplicaciones');
                $venta->load(['pagos.cobros', 'cobros']);
                $this->calendario->aplicar($venta, $cobro, $desde);
            }
        });

        return "Cobro {$cobro->folio} actualizado.";
    }

    /**
     * Cancelar un cobro. Pasadas sus primeras 24 horas ya no se edita: se
     * cancela y se vuelve a capturar.
     */
    public function cancelarCobro(Venta $venta, Cobro $cobro): string
    {
        DB::transaction(function () use ($venta, $cobro) {
            foreach ($cobro->evidencias as $ev) {
                if (Storage::disk('public')->exists($ev->archivo)) {
                    Storage::disk('public')->delete($ev->archivo);
                }
            }

            VentaBitacora::registrar(
                $venta,
                'cobro_cancelado',
                "Se canceló el cobro {$cobro->folio} por \$" . number_format((float) $cobro->monto, 2),
                ['folio' => $cobro->folio, 'monto' => (float) $cobro->monto]
            );

            $cobro->delete();
        });

        return 'Cobro cancelado.';
    }

    /** Recorre el calendario para que empiece en otra fecha. */
    public function recorrer(Venta $venta, Carbon $nuevaFecha): string
    {
        $movidas = $this->calendario->recorrer($venta, $nuevaFecha);

        return $movidas > 0
            ? "Se recorrieron {$movidas} fecha(s). Las parcialidades ya cobradas no se movieron."
            : 'No había fechas por mover.';
    }

    /** Reparte la diferencia entre las parcialidades sin cobrar. */
    public function rebalancear(Venta $venta): string
    {
        $r = $this->calendario->rebalancear($venta);

        if (! empty($r['sin_donde'])) {
            throw OperacionRechazada::conflicto(
                'Todas las parcialidades tienen cobros; no hay dónde repartir la diferencia. Agrega una parcialidad nueva.',
                'plan'
            );
        }

        return $r['ajustadas'] > 0
            ? 'Se repartió la diferencia entre ' . $r['ajustadas'] . ' parcialidad(es).'
            : 'El plan ya cuadra con el total.';
    }

    /** Reasigna a las parcialidades pendientes el excedente de abonos sueltos o que se pasaron de lo que les tocaba. */
    public function absorberExcedente(Venta $venta): string
    {
        $r = $this->calendario->absorberExcedente($venta);

        if ($r['excedente'] < 0.01) {
            return 'No hay excedente por repartir.';
        }

        return 'Se aplicaron $'.number_format($r['excedente'], 2).' a '.$r['ajustadas'].' parcialidad(es) pendiente(s).';
    }

    /** Agrega una parcialidad al final del plan. */
    public function agregarParcialidad(Venta $venta, array $data): VentaPago
    {
        $this->asegurarQueCuadra($venta, null, (float) $data['monto']);

        $pago = $venta->pagos()->create($data + ['orden' => (int) $venta->pagos()->max('orden') + 1]);

        VentaBitacora::registrar($venta, 'parcialidad_agregada', "Se agregó «{$data['nombre']}»", $data);

        return $pago;
    }

    /**
     * La suma del calendario no puede pasar de lo que exige la venta.
     * $pago es el que se edita (null si es nuevo). Si el plan ya venía
     * pasado, se deja bajar pero nunca subir más.
     */
    private function asegurarQueCuadra(Venta $venta, ?VentaPago $pago, float $nuevo): void
    {
        $exigible = round($venta->montoExigible(), 2);
        $otros = round((float) $venta->pagos()->when($pago, fn ($q) => $q->where('id', '!=', $pago->id))->sum('monto'), 2);
        $suma = round($otros + $nuevo, 2);
        $antes = round($otros + ($pago ? (float) $pago->monto : 0), 2);

        if ($suma > $exigible + 0.009 && $suma > $antes + 0.009) {
            $cabe = max(0, round($exigible - $otros, 2));
            throw OperacionRechazada::datoInvalido(
                'monto',
                'La suma de los pagos no cuadra: con este monto el calendario suma $'.number_format($suma, 2)
                .' y la venta es de $'.number_format($exigible, 2).'. '
                .($cabe > 0 ? 'Este pago puede ser de máximo $'.number_format($cabe, 2).'.' : 'Ya no queda nada por repartir en el calendario.')
            );
        }
    }

    /** Cambia la fecha o el monto de una parcialidad concreta. */
    public function actualizarParcialidad(Venta $venta, VentaPago $pago, array $data): string
    {
        // Lo ya cobrado marca el piso: por debajo, el recibo dejaría de cuadrar.
        $cobrado = $pago->cobrado();

        if ($data['monto'] < $cobrado - 0.009) {
            throw OperacionRechazada::datoInvalido(
                'monto',
                'No puede quedar por debajo de lo ya cobrado ($' . number_format($cobrado, 2) . ').'
            );
        }

        $this->asegurarQueCuadra($venta, $pago, (float) $data['monto']);

        $antes = ['fecha' => $pago->fecha?->format('Y-m-d'), 'monto' => (float) $pago->monto];

        $pago->update($data);

        VentaBitacora::registrar(
            $venta,
            'parcialidad_editada',
            "Se ajustó «{$pago->nombre}»",
            ['antes' => $antes, 'despues' => ['fecha' => $data['fecha'], 'monto' => (float) $data['monto']]]
        );

        return 'Parcialidad actualizada.';
    }

    /**
     * Elimina una parcialidad sin cobros. Lo que cubría se tiene que mover a
     * otros pagos: con $ajuste = 'auto' se reparte en partes iguales entre
     * los pagos que no tienen ningún cobro (lo ya pagado no se toca); con
     * 'manual' solo se elimina y el usuario cambia los montos a mano.
     */
    public function eliminarParcialidad(Venta $venta, VentaPago $pago, string $ajuste = 'manual'): string
    {
        if ($pago->tieneCobros()) {
            throw OperacionRechazada::conflicto('Esa parcialidad ya tiene cobros; cancela primero sus cobros.', 'plan');
        }

        $nombre = $pago->nombre;
        $monto = round((float) $pago->monto, 2);

        $destino = $ajuste === 'auto'
            ? $venta->pagos()->where('id', '!=', $pago->id)->orderBy('orden')->orderBy('id')->get()
                ->reject(fn (VentaPago $p) => $p->tieneCobros())->values()
            : collect();

        if ($ajuste === 'auto' && $destino->isEmpty() && $monto > 0) {
            throw OperacionRechazada::conflicto('No queda ningún otro pago sin cobros donde repartir $'.number_format($monto, 2).'. Agrega un pago o elige ajustarlo a mano.', 'plan');
        }

        $detalle = [];
        DB::transaction(function () use ($venta, $pago, $nombre, $monto, $destino, &$detalle) {
            $pago->delete();

            // Partes iguales en centavos; el último absorbe el centavo del redondeo.
            if ($destino->isNotEmpty() && $monto > 0) {
                $centavos = (int) round($monto * 100);
                $cada = intdiv($centavos, $destino->count());
                foreach ($destino as $i => $p) {
                    $suma = ($i === $destino->count() - 1 ? $centavos - $cada * ($destino->count() - 1) : $cada) / 100;
                    $p->monto = round((float) $p->monto + $suma, 2);
                    $p->save();
                    $detalle[] = "«{$p->nombre}» +$".number_format($suma, 2);
                }
            }

            VentaBitacora::registrar(
                $venta,
                'parcialidad_eliminada',
                "Se eliminó «{$nombre}» ($".number_format($monto, 2).')'
                    .($detalle ? '; se repartió automático: '.implode(', ', $detalle) : '; los montos se ajustan a mano'),
                ['monto' => $monto, 'ajuste' => $detalle ? 'auto' : 'manual']
            );
        });

        if ($detalle) {
            return 'Pago eliminado. Sus $'.number_format($monto, 2).' se repartieron entre '.count($detalle).' pago(s) pendiente(s).';
        }

        return $monto > 0
            ? 'Pago eliminado. Ajusta los montos de los demás pagos: faltan $'.number_format($monto, 2).' por cubrir en el calendario.'
            : 'Pago eliminado.';
    }
}
