<?php

namespace App\Services\ServicioTecnico;

use App\Models\OrdenServicio;
use App\Models\PresupuestoConcepto;
use App\Models\PresupuestoDecision;
use App\Models\PresupuestoServicio;
use App\Models\Refaccion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Presupuestos de servicio técnico: se arman, se envían, vencen, se
 * sustituyen por una versión nueva y el cliente (o alguien en su nombre,
 * con evidencia) los aprueba o rechaza. Una ampliación agrega trabajo que
 * apareció al reparar sin tocar lo que ya estaba aprobado.
 */
class Presupuestos
{
    public const VIGENCIA_DIAS = 15;

    public const CONDICIONES = "Precios en pesos mexicanos. No se realiza ningún trabajo con costo sin tu autorización.\n"
        ."Si encontramos una falla adicional al reparar, te enviaremos un trabajo adicional para que lo autorices antes de hacerlo.\n"
        ."La garantía del servicio cubre el trabajo realizado y las refacciones instaladas.";

    public function __construct(private readonly OrdenesServicio $ordenes)
    {
    }

    /* -------------------------------- Armar -------------------------------- */

    /**
     * Abre un borrador (o regresa el que ya está abierto). La base toma las
     * refacciones del diagnóstico; una versión nueva copia la anterior.
     */
    public function nuevo(OrdenServicio $orden, string $tipo, User $quien): PresupuestoServicio
    {
        $ampliacion = $tipo === 'ampliacion';

        if ($ampliacion) {
            $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::EN_REPARACION, OrdenServicio::ESPERA_REFACCION], true),
                'El trabajo adicional se pide durante la reparación.');
        } else {
            $this->ordenes->exigir(in_array($orden->estado, [OrdenServicio::DIAGNOSTICO_PUBLICADO, OrdenServicio::ESPERANDO_DECISION], true),
                $orden->sin_reparar ? 'La orden ya terminó: solo falta devolver el equipo.' : 'El presupuesto se arma después de publicar el diagnóstico.');
        }

        $abierto = $orden->presupuestos()->where('tipo', $tipo)->where('estado', PresupuestoServicio::BORRADOR)->first();
        if ($abierto) {
            return $abierto;
        }

        return DB::transaction(function () use ($orden, $tipo, $ampliacion, $quien) {
            $n = $orden->presupuestos()->where('tipo', $tipo)->lockForUpdate()->count() + 1;
            $anterior = $ampliacion ? null : $orden->presupuestos()->where('tipo', 'base')->latest('id')->first();

            $p = $orden->presupuestos()->create([
                'folio' => $orden->folio.'-'.($ampliacion ? 'A' : 'P').$n,
                'tipo' => $tipo,
                'version' => $n,
                'sustituye_a_id' => $anterior?->id,
                'estado' => PresupuestoServicio::BORRADOR,
                'aplica_iva' => $anterior?->aplica_iva ?? true,
                'vigencia_hasta' => today()->addDays(self::VIGENCIA_DIAS),
                'plazo_dias' => $anterior?->plazo_dias,
                'condiciones' => $anterior?->condiciones ?? self::CONDICIONES,
                'created_by' => $quien->id,
            ]);

            if ($anterior) {
                foreach ($anterior->conceptos as $c) {
                    $p->conceptos()->create($c->only(['categoria', 'refaccion_id', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'importe', 'orden']));
                }
            } elseif (! $ampliacion) {
                $i = 0;
                foreach ($orden->refacciones_necesarias ?? [] as $r) {
                    $ref = ! empty($r['refaccion_id']) ? Refaccion::find($r['refaccion_id']) : null;
                    $p->conceptos()->create([
                        'categoria' => 'refaccion', 'refaccion_id' => $ref?->id, 'descripcion' => $r['nombre'],
                        'cantidad' => $r['cantidad'] ?? 1, 'precio_unitario' => (float) ($ref?->price ?? 0), 'orden' => $i++,
                    ]);
                }
                $p->conceptos()->create(['categoria' => 'mano_obra', 'descripcion' => 'Mano de obra: '.Str::limit((string) $orden->trabajo_sugerido, 200, ''),
                    'cantidad' => 1, 'precio_unitario' => 0, 'orden' => $i]);
            }

            $p->recalcular();
            $this->ordenes->evento($orden, $quien, 'presupuesto_borrador', null, null,
                'Se abrió el borrador '.$p->folio.($anterior ? ' (sustituirá a '.$anterior->folio.')' : '').'.');

            return $p->fresh('conceptos');
        });
    }

    /** Guarda los conceptos y condiciones de un borrador. */
    public function guardar(PresupuestoServicio $p, array $d, User $quien): PresupuestoServicio
    {
        $this->ordenes->exigir($p->editable(), 'Este presupuesto ya se envió: para cambiarlo, haz una versión nueva.');

        $conceptos = collect($d['conceptos'] ?? [])->filter(fn ($c) => filled($c['descripcion'] ?? null))->values();
        $this->ordenes->exigir($conceptos->isNotEmpty(), 'Agrega al menos un concepto.', 'conceptos');

        // Envío opcional: va como un concepto más al final (categoría flete),
        // así suma al subtotal, lleva IVA y sale en el PDF como «Envío».
        if (array_key_exists('envio', $d)) {
            $conceptos = $conceptos->reject(fn ($c) => ($c['categoria'] ?? null) === 'flete')->values();
            if ((float) ($d['envio'] ?? 0) > 0) {
                $conceptos->push(['categoria' => 'flete', 'descripcion' => 'Envío', 'cantidad' => 1, 'precio_unitario' => (float) $d['envio']]);
            }
        }

        DB::transaction(function () use ($p, $d, $conceptos, $quien) {
            $p->conceptos()->delete();
            foreach ($conceptos as $i => $c) {
                $p->conceptos()->create([
                    'categoria' => array_key_exists($c['categoria'] ?? '', PresupuestoConcepto::CATEGORIAS) ? $c['categoria'] : 'otro',
                    'refaccion_id' => $c['refaccion_id'] ?? null,
                    'descripcion' => trim($c['descripcion']),
                    'cantidad' => max(0.01, (float) ($c['cantidad'] ?? 1)),
                    'precio_unitario' => max(0, (float) ($c['precio_unitario'] ?? 0)),
                    'costo_unitario' => isset($c['costo_unitario']) && $c['costo_unitario'] !== '' ? (float) $c['costo_unitario'] : null,
                    'orden' => $i,
                ]);
            }
            $p->update([
                'aplica_iva' => (bool) ($d['aplica_iva'] ?? false),
                'vigencia_hasta' => $d['vigencia_hasta'],
                'plazo_dias' => $d['plazo_dias'] ?? null,
                'condiciones' => $d['condiciones'] ?? null,
                'nota_cliente' => $d['nota_cliente'] ?? null,
            ]);
            $p->recalcular();
            $this->ordenes->evento($p->orden, $quien, 'presupuesto_guardado', null, null, 'Se guardó el borrador '.$p->folio.' ($'.number_format((float) $p->total, 2).').');
        });

        return $p->fresh('conceptos');
    }

    /* -------------------------------- Enviar -------------------------------- */

    public function enviar(PresupuestoServicio $p, User $quien): PresupuestoServicio
    {
        $orden = $p->orden;
        $this->ordenes->exigir($p->editable(), 'Este presupuesto ya se envió.');
        $this->ordenes->exigir($p->conceptos()->exists() && (float) $p->total > 0, 'El presupuesto no tiene importe: revisa los precios.');
        $this->ordenes->exigir($p->vigencia_hasta && $p->vigencia_hasta->gte(today()), 'La vigencia debe ser hoy o una fecha futura.');

        $a = $p->esAmpliacion() ? OrdenServicio::AMPLIACION_PENDIENTE : OrdenServicio::ESPERANDO_DECISION;
        if ($p->esAmpliacion()) {
            $this->ordenes->exigir($orden->estado === OrdenServicio::EN_REPARACION, 'Reanuda la reparación antes de enviar el trabajo adicional.');
        } else {
            $this->ordenes->exigir($orden->puedePasarA($a), 'La orden no está en un punto donde se pueda enviar presupuesto.');
        }

        DB::transaction(function () use ($p, $orden, $a, $quien) {
            // Lo enviado antes sin respuesta deja de poderse responder: manda la versión nueva.
            if (! $p->esAmpliacion()) {
                $orden->presupuestos()->where('tipo', 'base')->whereKeyNot($p->id)
                    ->whereIn('estado', [PresupuestoServicio::ENVIADO, PresupuestoServicio::VENCIDO])
                    ->update(['estado' => PresupuestoServicio::SUSTITUIDO]);
            }

            $p->update(['estado' => PresupuestoServicio::ENVIADO, 'enviado_por' => $quien->id, 'enviado_en' => now()]);
            $de = $orden->estado;
            $orden->update(['estado' => $a, 'siguiente_paso' => null, 'actualizada_cliente_en' => now()]);

            $texto = ($p->esAmpliacion()
                    ? 'Encontramos trabajo adicional y te enviamos '.$p->folio
                    : ($p->sustituye_a_id ? 'Te enviamos una versión nueva del presupuesto ('.$p->folio.')' : 'Te enviamos el presupuesto '.$p->folio))
                .' por $'.number_format((float) $p->total, 2).'. Vigente hasta el '.$p->vigencia_hasta->format('d/m/Y').'.';
            $this->ordenes->evento($orden, $quien, $p->esAmpliacion() ? 'ampliacion_enviada' : 'presupuesto_enviado', $de, $a, $texto, true, ['presupuesto_id' => $p->id]);
        });

        $this->ordenes->avisarCliente($orden, $p->esAmpliacion() ? 'ampliacion' : 'presupuesto');

        return $p->fresh();
    }

    /**
     * Reabre un presupuesto enviado (o vencido) que el cliente aún no
     * responde, para corregirlo completo: vuelve a borrador con el mismo
     * folio y la orden regresa al paso anterior. Mientras se corrige, la
     * liga del cliente no deja responderlo; al reenviarlo le llega de nuevo.
     */
    public function reabrir(PresupuestoServicio $p, User $quien): PresupuestoServicio
    {
        $orden = $p->orden;
        $this->ordenes->exigir(in_array($p->estado, [PresupuestoServicio::ENVIADO, PresupuestoServicio::VENCIDO], true),
            match ($p->estado) {
                PresupuestoServicio::APROBADO => 'Este presupuesto ya está aprobado: para cobrar algo más, agrega un trabajo adicional.',
                PresupuestoServicio::RECHAZADO => 'Este presupuesto ya fue rechazado: haz una versión nueva.',
                PresupuestoServicio::BORRADOR => 'Este presupuesto ya está en borrador: edítalo directamente.',
                default => 'Este presupuesto ya no se puede editar.',
            });
        $this->ordenes->exigir(! $p->decisiones()->exists(), 'Este presupuesto ya tiene respuesta del cliente.');
        $this->ordenes->exigir(! $orden->presupuestos()->where('tipo', $p->tipo)->where('estado', PresupuestoServicio::BORRADOR)->exists(),
            'Ya hay un borrador abierto de este presupuesto: termínalo o descártalo primero.');

        DB::transaction(function () use ($p, $orden, $quien) {
            $p->update([
                'estado' => PresupuestoServicio::BORRADOR,
                'enviado_por' => null,
                'enviado_en' => null,
                // Si ya venció, se le da la vigencia normal para que se pueda reenviar.
                'vigencia_hasta' => $p->vigencia_hasta && $p->vigencia_hasta->gte(today()) ? $p->vigencia_hasta : today()->addDays(self::VIGENCIA_DIAS),
            ]);

            $de = $orden->estado;
            $a = $p->esAmpliacion() ? OrdenServicio::EN_REPARACION : OrdenServicio::DIAGNOSTICO_PUBLICADO;
            if (in_array($de, [OrdenServicio::ESPERANDO_DECISION, OrdenServicio::AMPLIACION_PENDIENTE], true)) {
                $orden->update(['estado' => $a, 'siguiente_paso' => null]);
            }

            $this->ordenes->evento($orden, $quien, 'presupuesto_reabierto', $de, $orden->estado,
                'Se reabrió '.$p->folio.' para corregirlo; se reenviará al cliente.', false, ['presupuesto_id' => $p->id]);
        });

        return $p->fresh('conceptos');
    }

    /** Marca como vencidos los enviados que ya pasaron su vigencia (se llama al abrir la orden o el portal). */
    public function revisarVencimientos(OrdenServicio $orden): void
    {
        $vencidos = $orden->presupuestos()->where('estado', PresupuestoServicio::ENVIADO)->whereDate('vigencia_hasta', '<', today())->get();

        foreach ($vencidos as $p) {
            $p->update(['estado' => PresupuestoServicio::VENCIDO]);
            $this->ordenes->evento($orden, null, 'presupuesto_vencido', null, null,
                'El '.($p->esAmpliacion() ? 'trabajo adicional' : 'presupuesto').' '.$p->folio.' venció sin respuesta. Te enviaremos uno actualizado.', true);
            // A quien lo envió: es su presupuesto.
            $this->ordenes->avisarEncargado($orden, 'st.presupuestar', 'Presupuesto vencido · '.$p->folio,
                'Venció sin respuesta del cliente. Haz una versión nueva para que pueda decidir.', encargadoId: $p->enviado_por);
        }
    }

    /* -------------------------------- Decidir ------------------------------- */

    /**
     * Registra la respuesta. Desde el portal la da el cliente; desde el
     * sistema, un usuario con permiso; la evidencia de cómo lo autorizó es opcional.
     */
    public function decidir(PresupuestoServicio $p, string $decision, array $d, ?User $capturista, ?UploadedFile $evidencia = null, ?string $ip = null, ?string $agente = null): PresupuestoServicio
    {
        $this->ordenes->exigir(in_array($decision, [PresupuestoServicio::APROBADO, PresupuestoServicio::RECHAZADO], true), 'Decisión no válida.');
        if ($decision === PresupuestoServicio::RECHAZADO) {
            $this->ordenes->exigir(filled($d['motivo'] ?? null), 'Cuéntanos por qué lo rechazas.', 'motivo');
        }

        $orden = $p->orden;
        $guardada = null;

        try {
            DB::transaction(function () use ($p, $decision, $d, $capturista, $evidencia, $ip, $agente, $orden, &$guardada) {
                // Candado: dos clics o dos personas a la vez solo cuentan una vez.
                $fresco = PresupuestoServicio::query()->lockForUpdate()->findOrFail($p->id);
                if ($fresco->venceYa()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['presupuesto' => 'Este presupuesto ya venció. Te enviaremos uno actualizado.']);
                }
                $this->ordenes->exigir($fresco->estado === PresupuestoServicio::ENVIADO,
                    match ($fresco->estado) {
                        PresupuestoServicio::SUSTITUIDO => 'Hay una versión más reciente de este presupuesto: responde esa.',
                        PresupuestoServicio::CANCELADO => 'La orden se canceló: este presupuesto ya no se puede responder.',
                        default => 'Este presupuesto ya tiene respuesta.',
                    }, 'presupuesto');

                if ($evidencia) {
                    $ext = strtolower($evidencia->getClientOriginalExtension() ?: 'bin');
                    $guardada = $evidencia->storeAs('servicio-tecnico/'.$orden->id, 'decision-'.Str::uuid().'.'.$ext, OrdenesServicio::DISCO);
                }

                $fresco->decisiones()->create([
                    'decision' => $decision,
                    'motivo' => $d['motivo'] ?? null,
                    'canal' => $capturista ? ($d['canal'] ?? 'telefono') : 'portal',
                    'nombre' => mb_substr(trim((string) ($d['nombre'] ?? '')), 0, 160) ?: 'Sin nombre',
                    'capturado_por' => $capturista?->id,
                    'evidencia_path' => $guardada,
                    'ip' => $ip,
                    'user_agent' => $agente ? mb_substr($agente, 0, 255) : null,
                    'total' => $fresco->total,
                ]);
                $fresco->update(['estado' => $decision, 'decidido_en' => now()]);

                $aprobado = $decision === PresupuestoServicio::APROBADO;
                $de = $orden->estado;
                $a = $fresco->esAmpliacion() ? OrdenServicio::EN_REPARACION : ($aprobado ? OrdenServicio::APROBADA : OrdenServicio::LISTA_DEVOLUCION);
                $orden->update(['estado' => $a, 'siguiente_paso' => null, 'actualizada_cliente_en' => now()]);

                $quien = trim((string) ($d['nombre'] ?? '')) ?: 'el cliente';
                $texto = ($fresco->esAmpliacion() ? 'Trabajo adicional ' : 'Presupuesto ').$fresco->folio.' '.($aprobado ? 'aprobado' : 'rechazado').' por '.$quien
                    .($capturista ? ' ('.(PresupuestoDecision::CANALES[$d['canal'] ?? 'telefono'] ?? '').', registrado por '.$capturista->name.')' : '')
                    .(! $aprobado && filled($d['motivo'] ?? null) ? '. Motivo: '.$d['motivo'] : '').'.';
                $this->ordenes->evento($orden, $capturista, $aprobado ? 'presupuesto_aprobado' : 'presupuesto_rechazado', $de, $a, $texto, true,
                    ['presupuesto_id' => $fresco->id, 'total' => (float) $fresco->total]);

                // No aprobó la reparación: el proceso termina aquí y solo se le devuelve el equipo.
                if (! $aprobado && ! $fresco->esAmpliacion()) {
                    $this->ordenes->terminarSinReparar($orden, (string) $d['motivo']);
                }
            });
        } catch (\Throwable $e) {
            if ($guardada) {
                \Illuminate\Support\Facades\Storage::disk(OrdenesServicio::DISCO)->delete($guardada);
            }
            throw $e;
        }

        $p->refresh();
        $orden->refresh();
        $titulo = ($p->esAmpliacion() ? 'Trabajo adicional ' : 'Presupuesto ').($p->estado === PresupuestoServicio::APROBADO ? 'aprobado' : 'rechazado').' · '.$orden->folio;
        $texto = $p->estado === PresupuestoServicio::APROBADO
            ? ($p->esAmpliacion() ? 'Ya se puede hacer el trabajo adicional.' : 'Ya se puede iniciar la reparación.')
            : ($p->esAmpliacion() ? 'Sigue solo con el trabajo ya autorizado.' : 'El proceso terminó: solo falta devolver el equipo.');
        if ($orden->sin_reparar) {
            $this->ordenes->avisarCliente($orden, 'lista');
        }
        $this->ordenes->avisarEncargado($orden, 'st.asignar', $titulo, $texto, $capturista, ingeniero: true);

        return $p;
    }

    /**
     * El cliente ya había aprobado y cambió de opinión. «editar»: la
     * aprobación queda sin efecto y se abre una versión nueva para
     * corregirla y reenviarla. «cancelar»: ya no quiere la reparación, el
     * proceso termina y solo se devuelve el equipo. La aprobación original
     * no se borra: queda en el historial junto con el cambio.
     */
    public function cambiarDecision(PresupuestoServicio $p, string $accion, array $d, User $quien, ?UploadedFile $evidencia = null): PresupuestoServicio
    {
        $this->ordenes->exigir(in_array($accion, ['editar', 'cancelar'], true), 'Elige qué quiere el cliente.', 'accion');
        $orden = $p->orden;
        $guardada = null;

        try {
            $nuevo = DB::transaction(function () use ($p, $accion, $d, $quien, $evidencia, $orden, &$guardada) {
                $fresco = PresupuestoServicio::query()->lockForUpdate()->findOrFail($p->id);
                OrdenServicio::query()->lockForUpdate()->findOrFail($orden->id);
                $orden->refresh();
                $this->ordenes->exigir(! $fresco->esAmpliacion() && $fresco->estado === PresupuestoServicio::APROBADO, 'Solo se cambia la decisión de un presupuesto aprobado.');
                $this->ordenes->exigir($accion === 'editar' ? in_array($orden->estado, OrdenServicio::REPRESUPUESTABLES, true) : $orden->cancelable(),
                    $accion === 'editar' ? 'La reparación ya se terminó: el presupuesto ya no se puede editar.' : 'Esta orden ya no se puede cancelar.');

                if ($evidencia) {
                    $ext = strtolower($evidencia->getClientOriginalExtension() ?: 'bin');
                    $guardada = $evidencia->storeAs('servicio-tecnico/'.$orden->id, 'decision-'.Str::uuid().'.'.$ext, OrdenesServicio::DISCO);
                }

                $fresco->decisiones()->create([
                    'decision' => $accion === 'editar' ? PresupuestoDecision::CAMBIOS : PresupuestoServicio::RECHAZADO,
                    'motivo' => $d['motivo'],
                    'canal' => $d['canal'],
                    'nombre' => mb_substr(trim($d['nombre']), 0, 160),
                    'capturado_por' => $quien->id,
                    'evidencia_path' => $guardada,
                    'total' => $fresco->total,
                ]);

                $de = $orden->estado;
                $como = $d['nombre'].' ('.(PresupuestoDecision::CANALES[$d['canal']] ?? '').', registrado por '.$quien->name.'). Motivo: '.$d['motivo'];

                if ($accion === 'cancelar') {
                    $fresco->update(['estado' => PresupuestoServicio::RECHAZADO, 'decidido_en' => now()]);
                    $this->ordenes->evento($orden, $quien, 'decision_cambiada', $de, OrdenServicio::LISTA_DEVOLUCION,
                        'Presupuesto '.$fresco->folio.' estaba aprobado y ya no se quiso la reparación: '.$como, true, ['presupuesto_id' => $fresco->id]);
                    $this->ordenes->terminarSinReparar($orden, $d['motivo'], $quien, (bool) ($d['regresar_refacciones'] ?? false));

                    return $fresco;
                }

                $fresco->update(['estado' => PresupuestoServicio::SUSTITUIDO]);
                // Un trabajo adicional sin responder se vuelve a pedir después, si hace falta.
                $orden->presupuestos()->where('tipo', 'ampliacion')->whereIn('estado', [PresupuestoServicio::ENVIADO, PresupuestoServicio::VENCIDO])
                    ->update(['estado' => PresupuestoServicio::CANCELADO]);
                $orden->update(['estado' => OrdenServicio::DIAGNOSTICO_PUBLICADO, 'siguiente_paso' => 'Te enviaremos el presupuesto con los cambios que pediste.',
                    'espera_motivo' => null, 'espera_fecha_estimada' => null, 'actualizada_cliente_en' => now()]);
                $this->ordenes->evento($orden, $quien, 'decision_cambiada', $de, OrdenServicio::DIAGNOSTICO_PUBLICADO,
                    'La aprobación de '.$fresco->folio.' quedó sin efecto porque se pidieron cambios: '.$como, true, ['presupuesto_id' => $fresco->id]);

                return $this->nuevo($orden, 'base', $quien);
            });
        } catch (\Throwable $e) {
            if ($guardada) {
                \Illuminate\Support\Facades\Storage::disk(OrdenesServicio::DISCO)->delete($guardada);
            }
            throw $e;
        }

        $orden->refresh();
        $titulo = ($accion === 'cancelar' ? 'El cliente ya no quiso la reparación · ' : 'Detén la reparación: cambia el presupuesto · ').$orden->folio;
        $texto = $accion === 'cancelar' ? 'El proceso terminó: solo falta devolver el equipo.' : 'El cliente pidió cambios. Espera a que apruebe la versión nueva.';
        if ($accion === 'cancelar') {
            $this->ordenes->avisarCliente($orden, 'lista');
        }
        $this->ordenes->avisarEncargado($orden, 'st.asignar', $titulo, $texto, $quien, ingeniero: true);

        return $nuevo;
    }
}
