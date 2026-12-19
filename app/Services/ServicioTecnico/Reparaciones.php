<?php

namespace App\Services\ServicioTecnico;

use App\Models\CriterioValidacion;
use App\Models\OrdenServicio;
use App\Models\OrdenServicioTrabajo;
use App\Models\User;
use App\Services\Almacen\TomaDeRefacciones;
use App\Notifications\OrdenServicioAviso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reparación y validación técnica. La validación es una decisión técnica
 * distinta de la aprobación comercial: confirma que se hicieron y
 * documentaron las pruebas de salida. La hace alguien distinto de quien
 * reparó; si una prueba falla, la orden regresa al ingeniero.
 */
class Reparaciones
{
    public const GARANTIA_DIAS = 90;

    public function __construct(private readonly OrdenesServicio $ordenes, private readonly TomaDeRefacciones $toma)
    {
    }

    /* ------------------------------ Reparación ------------------------------ */

    public function iniciar(OrdenServicio $orden, User $quien): OrdenServicio
    {
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir($orden->estado === OrdenServicio::APROBADA, 'La reparación se inicia cuando el cliente aprueba el presupuesto.');

        DB::transaction(function () use ($orden, $quien) {
            $orden->update(['estado' => OrdenServicio::EN_REPARACION, 'reparacion_iniciada_en' => now(), 'actualizada_cliente_en' => now()]);
            $this->ordenes->evento($orden, $quien, 'reparacion_iniciada', OrdenServicio::APROBADA, OrdenServicio::EN_REPARACION,
                'Comenzamos la reparación de tu equipo.', true);
        });

        return $orden->fresh();
    }

    /** Trabajo hecho o refacción usada. */
    public function registrar(OrdenServicio $orden, array $d, User $quien): OrdenServicioTrabajo
    {
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::EN_REPARACION, OrdenServicio::ESPERA_REFACCION, OrdenServicio::AMPLIACION_PENDIENTE], true),
            'Solo se registran trabajos durante la reparación.');

        // Refacciones: el ingeniero las toma sin esperar autorización (TomaDeRefacciones).
        if ($d['tipo'] === 'refaccion') {
            return DB::transaction(function () use ($orden, $d, $quien) {
                $r = $this->toma->tomar($d + ['origen' => 'fuera']);
                $t = $orden->trabajos()->create($r + ['tipo' => 'refaccion', 'user_id' => $quien->id]);
                $donde = ['inventario' => ' (del inventario)', 'fuera' => ' (fuera de inventario)', 'comprar' => ' (por comprar)'][$r['origen']];
                $this->ordenes->evento($orden, $quien, 'trabajo', null, null, 'Refacción: '.$r['cantidad'].' × '.$t->descripcion.$donde);

                return $t;
            });
        }

        $t = $orden->trabajos()->create([
            'tipo' => 'trabajo',
            'descripcion' => trim($d['descripcion']),
            'user_id' => $quien->id,
        ]);
        $this->ordenes->evento($orden, $quien, 'trabajo', null, null, 'Trabajo: '.$t->descripcion);

        return $t;
    }

    public function quitar(OrdenServicioTrabajo $t, User $quien): void
    {
        $orden = OrdenServicio::findOrFail($t->orden_servicio_id);
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::EN_REPARACION, OrdenServicio::ESPERA_REFACCION, OrdenServicio::AMPLIACION_PENDIENTE], true),
            'Ya no se pueden quitar trabajos: la orden pasó a validación.');

        DB::transaction(function () use ($t) {
            $this->toma->devolver($t->origen, $t->refaccion_id, $t->cantidad);
            $t->delete();
        });
        $this->ordenes->evento($orden, $quien, 'trabajo_quitado', null, null, 'Se quitó del registro: '.$t->descripcion
            .($t->origen === 'inventario' ? ' (regresó al inventario)' : ''));
    }

    public function esperarRefaccion(OrdenServicio $orden, array $d, User $quien): OrdenServicio
    {
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir($orden->estado === OrdenServicio::EN_REPARACION, 'Solo una orden en reparación queda en espera de refacción.');

        $fecha = ! empty($d['fecha_estimada']) ? \Illuminate\Support\Carbon::parse($d['fecha_estimada']) : null;
        $mensaje = trim((string) ($d['mensaje_cliente'] ?? '')) ?: 'Estamos esperando una refacción para continuar'
            .($fecha ? '; estimamos tenerla el '.$fecha->format('d/m/Y') : '').'.';

        DB::transaction(function () use ($orden, $d, $fecha, $mensaje, $quien) {
            $orden->update([
                'estado' => OrdenServicio::ESPERA_REFACCION,
                'espera_motivo' => $d['motivo'],
                'espera_fecha_estimada' => $fecha,
                'siguiente_paso' => $mensaje,
                'actualizada_cliente_en' => now(),
            ]);
            $this->ordenes->evento($orden, $quien, 'espera_refaccion', OrdenServicio::EN_REPARACION, OrdenServicio::ESPERA_REFACCION,
                'En espera de refacción (interno: '.$d['motivo'].').');
            $this->ordenes->evento($orden, $quien, 'espera_refaccion_cliente', null, null, $mensaje, true);
        });

        $this->ordenes->avisarCliente($orden, 'plazo');

        return $orden->fresh();
    }

    public function reanudar(OrdenServicio $orden, User $quien): OrdenServicio
    {
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir($orden->estado === OrdenServicio::ESPERA_REFACCION, 'La orden no está en espera.');

        DB::transaction(function () use ($orden, $quien) {
            $orden->update(['estado' => OrdenServicio::EN_REPARACION, 'espera_motivo' => null, 'espera_fecha_estimada' => null,
                'siguiente_paso' => null, 'actualizada_cliente_en' => now()]);
            $this->ordenes->evento($orden, $quien, 'reanudada', OrdenServicio::ESPERA_REFACCION, OrdenServicio::EN_REPARACION,
                'Llegó la refacción: continuamos con la reparación.', true);
        });

        return $orden->fresh();
    }

    /** Lo que falta para mandar a validación (vacío = se puede). */
    public function faltaParaValidar(OrdenServicio $orden): array
    {
        $falta = [];
        if (! $orden->trabajos()->where('tipo', 'trabajo')->exists()) {
            $falta[] = 'registrar al menos un trabajo realizado';
        }
        if (! $orden->evidencias()->where('etapa', 'reparacion')->where('momento', 'despues')->exists()) {
            $falta[] = 'subir evidencia de cómo quedó (después)';
        }
        if ($orden->presupuestos()->where('tipo', 'ampliacion')->where('estado', 'borrador')->exists()) {
            $falta[] = 'enviar o descartar el trabajo adicional en borrador';
        }

        return $falta;
    }

    public function enviarAValidacion(OrdenServicio $orden, User $quien): OrdenServicio
    {
        $this->ordenes->exigirIngeniero($orden, $quien);
        $this->ordenes->exigir($orden->estado === OrdenServicio::EN_REPARACION, 'Solo una orden en reparación se manda a validación.');
        $falta = $this->faltaParaValidar($orden);
        $this->ordenes->exigir(! $falta, 'Antes de mandar a validación falta: '.implode(', ', $falta).'.');

        DB::transaction(function () use ($orden, $quien) {
            $orden->update(['estado' => OrdenServicio::EN_VALIDACION, 'validacion_solicitada_en' => now(), 'actualizada_cliente_en' => now()]);
            $this->ordenes->evento($orden, $quien, 'a_validacion', OrdenServicio::EN_REPARACION, OrdenServicio::EN_VALIDACION,
                'Terminamos la reparación; ahora hacemos las pruebas finales.', true);
        });

        $this->ordenes->avisarEquipo($orden, 'st.validar', 'Validación pendiente · '.$orden->folio,
            $quien->name.' terminó la reparación de '.$orden->equipoTexto().'. Faltan las pruebas de salida.', $quien);

        return $orden->fresh();
    }

    /* ------------------------------ Validación ------------------------------ */

    /** Criterios que aplican a esta orden: generales + los de su tipo de equipo. */
    public function criterios(OrdenServicio $orden)
    {
        return CriterioValidacion::query()->paraTipo($orden->equipo?->equipment_type_id)->get();
    }

    /**
     * Registra las pruebas de salida. Si alguna falla, regresa al ingeniero
     * con las observaciones; si todas pasan, queda lista para devolución.
     *
     * @param  array{pruebas: array, observaciones?: string, garantia_dias?: int, firma?: string, usar_firma_registrada?: bool}  $d
     */
    public function validar(OrdenServicio $orden, array $d, User $quien): OrdenServicio
    {
        $this->ordenes->exigir($orden->estado === OrdenServicio::EN_VALIDACION, 'La orden no está en validación.');
        $this->ordenes->exigir((int) $orden->ingeniero_id !== (int) $quien->id,
            'Quien reparó no puede validar su propio trabajo: pide a otra persona que haga las pruebas de salida.');

        $pruebas = collect($d['pruebas'] ?? [])->filter(fn ($p) => filled($p['prueba'] ?? null))->values();
        $this->ordenes->exigir($pruebas->isNotEmpty(), 'Registra el resultado de las pruebas de salida.', 'pruebas');
        $this->ordenes->exigir($pruebas->every(fn ($p) => in_array($p['resultado'] ?? '', ['ok', 'falla', 'na'], true)), 'Marca el resultado de cada prueba.', 'pruebas');
        $falla = $pruebas->contains(fn ($p) => $p['resultado'] === 'falla');
        if ($falla) {
            $this->ordenes->exigir(filled($d['observaciones'] ?? null) || $pruebas->contains(fn ($p) => $p['resultado'] === 'falla' && filled($p['observacion'] ?? null)),
                'Explica qué falló para que el ingeniero lo corrija.', 'observaciones');
        }

        $firma = $this->firma($orden, $d, $quien);
        $this->ordenes->exigir((bool) $firma, 'Firma la validación (dibújala o usa tu firma registrada).', 'firma');

        DB::transaction(function () use ($orden, $d, $quien, $pruebas, $falla, $firma) {
            $v = $orden->validaciones()->create([
                'resultado' => $falla ? 'rechazada' : 'aprobada',
                'observaciones' => $d['observaciones'] ?? null,
                'firma_path' => $firma,
                'user_id' => $quien->id,
            ]);
            foreach ($pruebas as $p) {
                $orden->pruebas()->create([
                    'validacion_id' => $v->id, 'etapa' => 'validacion', 'prueba' => trim($p['prueba']),
                    'resultado' => $p['resultado'], 'observacion' => $p['observacion'] ?? null, 'user_id' => $quien->id,
                ]);
            }

            if ($falla) {
                $orden->update(['estado' => OrdenServicio::EN_REPARACION, 'actualizada_cliente_en' => now()]);
                $this->ordenes->evento($orden, $quien, 'validacion_rechazada', OrdenServicio::EN_VALIDACION, OrdenServicio::EN_REPARACION,
                    'La validación técnica no pasó y regresó al ingeniero. '.($d['observaciones'] ?? ''), false, ['validacion_id' => $v->id]);
                $this->ordenes->evento($orden, null, 'ajustes', null, null, 'Las pruebas finales detectaron un detalle; lo estamos corrigiendo.', true);
            } else {
                $orden->update([
                    'estado' => OrdenServicio::LISTA_DEVOLUCION,
                    'validada_en' => now(),
                    'validada_por' => $quien->id,
                    'garantia_servicio_dias' => (int) ($d['garantia_dias'] ?? self::GARANTIA_DIAS),
                    'lista_devolucion_en' => now(),
                    'siguiente_paso' => null,
                    'actualizada_cliente_en' => now(),
                ]);
                $this->ordenes->evento($orden, $quien, 'validacion_aprobada', OrdenServicio::EN_VALIDACION, OrdenServicio::LISTA_DEVOLUCION,
                    'Tu equipo pasó las pruebas finales y está listo para entregarse. Ya puedes descargar el reporte de servicio.', true, ['validacion_id' => $v->id]);
            }
        });

        $orden->refresh();
        if ($falla) {
            if ($orden->ingeniero) {
                $this->ordenes->notificar($orden->ingeniero, new OrdenServicioAviso($orden, 'Validación no pasó · '.$orden->folio,
                    $quien->name.' regresó la orden: '.Str::limit((string) ($d['observaciones'] ?? 'revisa las pruebas que fallaron'), 160)));
            }
        } else {
            $this->ordenes->avisarCliente($orden, 'lista');
            $this->ordenes->avisarEquipo($orden, 'st.asignar', 'Lista para devolución · '.$orden->folio,
                $orden->equipoTexto().' pasó la validación técnica. Coordina la devolución.', $quien);
        }

        return $orden;
    }

    /** El presupuesto se rechazó: se deja constancia y queda lista para devolverse sin reparar. */
    public function devolverSinReparar(OrdenServicio $orden, array $d, User $quien): OrdenServicio
    {
        $this->ordenes->exigir($orden->estado === OrdenServicio::RECHAZADA, 'Solo una orden con presupuesto rechazado se devuelve sin reparar.');

        DB::transaction(function () use ($orden, $d, $quien) {
            $orden->update([
                'estado' => OrdenServicio::LISTA_DEVOLUCION,
                'sin_reparar' => true,
                'motivo_sin_reparar' => $d['motivo'],
                'condicion_devolucion' => $d['condicion'],
                'lista_devolucion_en' => now(),
                'siguiente_paso' => null,
                'actualizada_cliente_en' => now(),
            ]);
            $this->ordenes->evento($orden, $quien, 'devolucion_sin_reparar', OrdenServicio::RECHAZADA, OrdenServicio::LISTA_DEVOLUCION,
                'Tu equipo se devolverá sin reparar. Motivo: '.$d['motivo'].'. Condición en que se entrega: '.$d['condicion'], true);
        });

        $this->ordenes->avisarCliente($orden->fresh(), 'lista');

        return $orden->fresh();
    }

    /** Guarda la firma dibujada, o copia la registrada del usuario. */
    private function firma(OrdenServicio $orden, array $d, User $quien): ?string
    {
        $disco = Storage::disk(OrdenesServicio::DISCO);
        $path = 'servicio-tecnico/'.$orden->id.'/firma-validacion-'.Str::uuid().'.png';

        if (! empty($d['firma']) && preg_match('/^data:image\/png;base64,(.+)$/', $d['firma'], $m)) {
            $png = base64_decode($m[1], true);
            if ($png && strlen($png) > 200) {
                $disco->put($path, $png);

                return $path;
            }
        }

        if (! empty($d['usar_firma_registrada']) && $quien->tieneFirma()) {
            $disco->put($path, Storage::disk(config('filesystems.fotos_disk', 'public'))->get($quien->firma_path));

            return $path;
        }

        return null;
    }
}
