<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Orden de servicio técnico (folio ST-AAAA-0000): un equipo del cliente que
 * entra al taller, se diagnostica, se presupuesta, se repara, se valida y se
 * devuelve. El estado técnico, el de entrega y el de cobranza van aparte.
 */
class OrdenServicio extends Model
{
    protected $table = 'ordenes_servicio';

    // Estados técnicos.
    public const RECIBIDA = 'recibida';
    public const ASIGNADA = 'asignada';
    public const EN_DIAGNOSTICO = 'en_diagnostico';
    public const DIAGNOSTICO_PUBLICADO = 'diagnostico_publicado';
    public const ESPERANDO_DECISION = 'esperando_decision';
    public const APROBADA = 'aprobada';
    public const RECHAZADA = 'rechazada';
    public const EN_REPARACION = 'en_reparacion';
    public const ESPERA_REFACCION = 'espera_refaccion';
    public const AMPLIACION_PENDIENTE = 'ampliacion_pendiente';
    public const EN_VALIDACION = 'en_validacion';
    public const LISTA_DEVOLUCION = 'lista_devolucion';
    public const ENTREGADA = 'entregada';
    public const CANCELADA = 'cancelada';

    /** Estado → [etiqueta interna, etiqueta para el cliente, tono, siguiente paso para el cliente]. */
    public const ESTADOS = [
        self::RECIBIDA => ['Recibida', 'Equipo recibido', 'info', 'Asignaremos un ingeniero para revisarlo.'],
        self::ASIGNADA => ['Asignada', 'En revisión técnica', 'info', 'Un ingeniero revisará tu equipo.'],
        self::EN_DIAGNOSTICO => ['En diagnóstico', 'En revisión técnica', 'warn', 'Estamos revisando tu equipo; te avisaremos del diagnóstico.'],
        self::DIAGNOSTICO_PUBLICADO => ['Diagnóstico publicado', 'Diagnóstico listo', 'ok', 'Prepararemos el presupuesto con lo que se propone hacer.'],
        self::ESPERANDO_DECISION => ['Esperando decisión', 'Presupuesto por decidir', 'warn', 'Revisa el presupuesto y apruébalo o recházalo.'],
        self::APROBADA => ['Aprobada', 'Reparación autorizada', 'ok', 'Iniciaremos la reparación.'],
        self::RECHAZADA => ['Presupuesto rechazado', 'Presupuesto rechazado', 'plain', 'Prepararemos la devolución de tu equipo.'],
        self::EN_REPARACION => ['En reparación', 'En reparación', 'info', 'Estamos reparando tu equipo.'],
        self::ESPERA_REFACCION => ['Esperando refacción', 'Esperando refacción', 'warn', 'Te avisaremos cuando llegue la refacción.'],
        self::AMPLIACION_PENDIENTE => ['Ampliación por decidir', 'Trabajo adicional por decidir', 'warn', 'Encontramos algo más: revisa el trabajo adicional y decide.'],
        self::EN_VALIDACION => ['En validación técnica', 'Pruebas finales', 'info', 'Estamos haciendo las pruebas de salida.'],
        self::LISTA_DEVOLUCION => ['Lista para devolución', 'Listo para entrega', 'ok', 'Tu equipo está listo; coordinaremos la entrega.'],
        self::ENTREGADA => ['Entregada', 'Equipo entregado', 'ok', ''],
        self::CANCELADA => ['Cancelada', 'Orden cancelada', 'plain', ''],
    ];

    /** Estados desde los que se puede cancelar: hasta antes de quedar reparada y validada. */
    public const CANCELABLES = [
        self::RECIBIDA, self::ASIGNADA, self::EN_DIAGNOSTICO, self::DIAGNOSTICO_PUBLICADO, self::ESPERANDO_DECISION, self::APROBADA, self::RECHAZADA,
        self::EN_REPARACION, self::ESPERA_REFACCION, self::AMPLIACION_PENDIENTE, self::EN_VALIDACION,
    ];

    /** Aprobada y sin terminar: si el cliente pide cambios, el presupuesto se puede volver a editar. */
    public const REPRESUPUESTABLES = [self::APROBADA, self::EN_REPARACION, self::ESPERA_REFACCION, self::AMPLIACION_PENDIENTE];

    /**
     * Transiciones permitidas: estado actual → estados a los que puede pasar.
     * Si se cancela o el cliente no aprueba, el proceso termina ahí: pasa
     * directo a LISTA_DEVOLUCION con sin_reparar, y solo falta devolverlo.
     */
    public const TRANSICIONES = [
        self::RECIBIDA => [self::ASIGNADA, self::LISTA_DEVOLUCION],
        self::ASIGNADA => [self::ASIGNADA, self::EN_DIAGNOSTICO, self::LISTA_DEVOLUCION],
        self::EN_DIAGNOSTICO => [self::ASIGNADA, self::DIAGNOSTICO_PUBLICADO, self::LISTA_DEVOLUCION],
        self::DIAGNOSTICO_PUBLICADO => [self::ASIGNADA, self::ESPERANDO_DECISION, self::LISTA_DEVOLUCION],
        self::ESPERANDO_DECISION => [self::APROBADA, self::ESPERANDO_DECISION, self::LISTA_DEVOLUCION],
        self::APROBADA => [self::EN_REPARACION, self::DIAGNOSTICO_PUBLICADO, self::LISTA_DEVOLUCION],
        self::RECHAZADA => [self::LISTA_DEVOLUCION],
        self::EN_REPARACION => [self::ESPERA_REFACCION, self::AMPLIACION_PENDIENTE, self::EN_VALIDACION, self::DIAGNOSTICO_PUBLICADO, self::LISTA_DEVOLUCION],
        self::ESPERA_REFACCION => [self::EN_REPARACION, self::DIAGNOSTICO_PUBLICADO, self::LISTA_DEVOLUCION],
        self::AMPLIACION_PENDIENTE => [self::EN_REPARACION, self::DIAGNOSTICO_PUBLICADO, self::LISTA_DEVOLUCION],
        self::EN_VALIDACION => [self::EN_REPARACION, self::LISTA_DEVOLUCION],
        self::LISTA_DEVOLUCION => [self::ENTREGADA],
        self::ENTREGADA => [],
        self::CANCELADA => [],
    ];

    /** Etapas de la barra del detalle y el estado a partir del cual cada una ya está hecha. */
    public const PASOS = [
        'Recepción' => [self::RECIBIDA],
        'Diagnóstico' => [self::ASIGNADA, self::EN_DIAGNOSTICO],
        'Presupuesto' => [self::DIAGNOSTICO_PUBLICADO, self::ESPERANDO_DECISION, self::RECHAZADA],
        'Reparación' => [self::APROBADA, self::EN_REPARACION, self::ESPERA_REFACCION, self::AMPLIACION_PENDIENTE],
        'Validación' => [self::EN_VALIDACION],
        'Devolución' => [self::LISTA_DEVOLUCION],
        'Cobranza' => [self::ENTREGADA],
    ];

    /** Accesorios que se marcan con una casilla al recibir (todos, para leer lo guardado). */
    public const ACCESORIOS = [
        'cable_corriente' => 'Cable de corriente',
        'cable_video' => 'Cable de video',
        'teclado' => 'Teclado',
        'control_remoto' => 'Control remoto',
        'maletin' => 'Maletín o estuche',
        'manual' => 'Manual',
        'adaptador' => 'Adaptador / fuente',
        'tapa_etc' => 'Tapa de impermeabilidad (ETC)',
        'valvula_succion' => 'Válvula de succión',
        'valvula_aire_agua' => 'Válvula de aire/agua',
        'tapon_biopsia' => 'Tapón de biopsia',
        'adaptador_limpieza' => 'Adaptador de limpieza',
        'protector_punta' => 'Protector de punta',
    ];

    /**
     * Qué casillas se ofrecen según el equipo: un endoscopio no trae cable
     * de corriente, de video ni teclado, pero sí válvulas y tapón de
     * biopsia. Lo demás se escribe en "Otros accesorios".
     */
    public const ACCESORIOS_POR_CLASE = [
        'endoscopio' => ['maletin', 'valvula_succion', 'valvula_aire_agua', 'tapon_biopsia', 'tapa_etc', 'adaptador_limpieza', 'protector_punta', 'manual'],
        'equipo' => ['cable_corriente', 'cable_video', 'teclado', 'control_remoto', 'adaptador', 'maletin', 'manual'],
    ];

    protected $fillable = [
        'folio', 'public_token', 'customer_id', 'contacto_id', 'equipo_cliente_id', 'estado', 'estado_entrega',
        'ingeniero_id', 'recibida_por', 'recibida_en', 'llegada', 'paqueteria_entrada', 'guia_entrada',
        'falla_reportada', 'condicion_fisica', 'accesorios', 'acepta_cargo_diagnostico', 'cargo_diagnostico',
        'falla_confirmada', 'diagnostico_cliente', 'trabajo_sugerido', 'refacciones_necesarias', 'notas_internas',
        'diagnostico_iniciado_en', 'diagnostico_publicado_en', 'siguiente_paso', 'actualizada_cliente_en', 'motivo_cancelacion',
        'reparacion_iniciada_en', 'espera_motivo', 'espera_fecha_estimada', 'validacion_solicitada_en', 'validada_en', 'validada_por',
        'garantia_servicio_dias', 'sin_reparar', 'motivo_sin_reparar', 'condicion_devolucion', 'lista_devolucion_en',
        'sin_cargos', 'motivo_sin_cargos', 'credito_dias', 'vence_cobro', 'entrega_modalidad', 'paqueteria_salida', 'guia_salida',
        'enviada_en', 'comprobante_envio_path', 'entregada_en', 'entregada_por', 'recibe_nombre', 'recibe_firma_path', 'acuse_path', 'entregada_con_saldo',
    ];

    protected $casts = [
        'accesorios' => 'array',
        'refacciones_necesarias' => 'array',
        'acepta_cargo_diagnostico' => 'boolean',
        'cargo_diagnostico' => 'decimal:2',
        'recibida_en' => 'datetime',
        'diagnostico_iniciado_en' => 'datetime',
        'diagnostico_publicado_en' => 'datetime',
        'actualizada_cliente_en' => 'datetime',
        'reparacion_iniciada_en' => 'datetime',
        'espera_fecha_estimada' => 'date',
        'validacion_solicitada_en' => 'datetime',
        'validada_en' => 'datetime',
        'sin_reparar' => 'boolean',
        'lista_devolucion_en' => 'datetime',
        'sin_cargos' => 'boolean',
        'vence_cobro' => 'date',
        'enviada_en' => 'datetime',
        'entregada_en' => 'datetime',
        'entregada_con_saldo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrdenServicio $o) {
            $o->public_token = $o->public_token ?: (string) Str::uuid();
        });
    }

    /** ST-2026-0001. Se llama dentro de la transacción de la recepción, con candado. */
    public static function siguienteFolio(): string
    {
        $anio = now()->year;
        $ultimo = static::query()->where('folio', 'like', "ST-{$anio}-%")->lockForUpdate()->max('folio');
        $n = $ultimo ? (int) substr($ultimo, -4) : 0;

        return sprintf('ST-%d-%04d', $anio, $n + 1);
    }

    /* ----------------------------- Relaciones ----------------------------- */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contacto(): BelongsTo
    {
        return $this->belongsTo(ClienteContacto::class, 'contacto_id');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(EquipoCliente::class, 'equipo_cliente_id');
    }

    public function ingeniero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ingeniero_id');
    }

    public function receptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibida_por');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(OrdenServicioEvidencia::class)->orderBy('id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(OrdenServicioAsignacion::class)->latest('id');
    }

    public function pruebas(): HasMany
    {
        return $this->hasMany(OrdenServicioPrueba::class)->orderBy('id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(OrdenServicioEvento::class)->latest('id');
    }

    public function presupuestos(): HasMany
    {
        return $this->hasMany(PresupuestoServicio::class);
    }

    public function trabajos(): HasMany
    {
        return $this->hasMany(OrdenServicioTrabajo::class)->orderBy('id');
    }

    public function validaciones(): HasMany
    {
        return $this->hasMany(OrdenServicioValidacion::class)->latest('id');
    }

    /** La venta que originó esta orden (una sola; la base lo garantiza). */
    public function venta(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Venta::class, 'orden_servicio_id');
    }

    public function entregadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregada_por');
    }

    public function ventaVigente(): ?Venta
    {
        $v = $this->venta;

        return $v && ! $v->cancelada() ? $v : null;
    }

    public function saldo(): float
    {
        return $this->ventaVigente()?->saldo() ?? 0.0;
    }

    /** Estado de cobranza para la orden: [etiqueta, tono]. Sale de la venta y sus cobros. */
    public function estadoCobro(): array
    {
        $v = $this->ventaVigente();
        if (! $v) {
            return $this->sin_cargos ? ['Sin cargos', 'plain'] : ['Sin venta', 'plain'];
        }
        $saldo = $v->saldo();
        if ($saldo <= 0) {
            return ['Pagado', 'ok'];
        }
        $vencido = $this->vence_cobro && $this->vence_cobro->lt(today());

        return [($v->totalCobrado() > 0 ? 'Pago parcial' : 'Saldo pendiente').($vencido ? ' · vencido' : ''), $vencido ? 'danger' : 'warn'];
    }

    public function estadoEntregaLabel(): string
    {
        return ['pendiente' => 'Pendiente', 'enviado' => 'Enviado', 'entregado' => 'Entregado'][$this->estado_entrega] ?? $this->estado_entrega;
    }

    public function validador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validada_por');
    }

    /** El presupuesto base aprobado (el último, si hubo versiones). */
    public function presupuestoAprobado(): ?PresupuestoServicio
    {
        return $this->presupuestos()->where('tipo', 'base')->where('estado', PresupuestoServicio::APROBADO)->latest('id')->first();
    }

    /** Lo que el cliente tiene que responder ahora (base o ampliación). */
    public function presupuestoPorResponder(): ?PresupuestoServicio
    {
        return $this->presupuestos()->where('estado', PresupuestoServicio::ENVIADO)->latest('id')->first();
    }

    /** Total autorizado: el presupuesto base aprobado más las ampliaciones aprobadas. */
    public function totalAutorizado(): float
    {
        $base = $this->presupuestoAprobado();

        return (float) ($base?->total ?? 0)
            + (float) $this->presupuestos()->where('tipo', 'ampliacion')->where('estado', PresupuestoServicio::APROBADO)->sum('total');
    }

    /** ¿La última validación regresó la orden al ingeniero? */
    public function regresadaDeValidacion(): bool
    {
        return $this->estado === self::EN_REPARACION && $this->validaciones()->value('resultado') === 'rechazada';
    }

    /** Otras órdenes que llegaron en la misma guía. */
    public function delMismoEnvio()
    {
        if (blank($this->guia_entrada)) {
            return collect();
        }

        return static::query()->where('guia_entrada', $this->guia_entrada)->where('customer_id', $this->customer_id)
            ->whereKeyNot($this->id)->with('equipo')->orderBy('id')->get();
    }

    /* ------------------------------ Visibilidad ----------------------------- */

    /** Quien no ve todas solo ve las que le asignaron o las que él recibió. */
    public function scopeVisiblesPara(Builder $q, User $user): Builder
    {
        if ($user->isAdmin() || $user->can('st.ver_todas')) {
            return $q;
        }

        $valida = $user->can('st.validar');

        return $q->where(fn ($w) => $w->where('ingeniero_id', $user->id)->orWhere('recibida_por', $user->id)
            // Quien valida ve las que están en su cola (y las que ya pasaron).
            ->when($valida, fn ($x) => $x->orWhereIn('estado', [self::EN_VALIDACION, self::LISTA_DEVOLUCION])));
    }

    public function visiblePara(User $user): bool
    {
        return $user->isAdmin() || $user->can('st.ver_todas')
            || (int) $this->ingeniero_id === (int) $user->id || (int) $this->recibida_por === (int) $user->id
            || ($user->can('st.validar') && in_array($this->estado, [self::EN_VALIDACION, self::LISTA_DEVOLUCION], true));
    }

    /* -------------------------------- Estado -------------------------------- */

    public function puedePasarA(string $estado): bool
    {
        return in_array($estado, self::TRANSICIONES[$this->estado] ?? [], true);
    }

    /** Refacciones que salieron del inventario para esta orden (al cancelar se pueden regresar). */
    public function refaccionesDeInventario()
    {
        return $this->trabajos->where('tipo', 'refaccion')->where('origen', 'inventario')->whereNotNull('refaccion_id');
    }

    public function cancelable(): bool
    {
        return in_array($this->estado, self::CANCELABLES, true);
    }

    /** Por qué terminó sin reparar: se canceló o el cliente no aprobó el presupuesto. */
    public function cierreSinRepararTexto(): string
    {
        return filled($this->motivo_cancelacion) ? 'Orden cancelada' : 'El cliente no aprobó la reparación';
    }

    public function estadoLabel(): string
    {
        if ($this->sin_reparar) {
            $como = filled($this->motivo_cancelacion) ? 'Cancelada' : 'No aprobada';

            return $como.($this->estado === self::ENTREGADA ? ' · devuelta' : ' · por devolver');
        }

        return self::ESTADOS[$this->estado][0] ?? $this->estado;
    }

    public function estadoCliente(): string
    {
        if ($this->estado === self::LISTA_DEVOLUCION && $this->estado_entrega === 'enviado') {
            return 'Enviado';
        }
        if ($this->sin_reparar) {
            return $this->estado === self::ENTREGADA ? 'Devuelto sin reparar' : 'Por devolver sin reparar';
        }

        return self::ESTADOS[$this->estado][1] ?? $this->estadoLabel();
    }

    public function estadoTono(): string
    {
        if ($this->sin_reparar) {
            return $this->estado === self::ENTREGADA ? 'plain' : 'warn';
        }

        return self::ESTADOS[$this->estado][2] ?? 'plain';
    }

    /** Lo que se le dice al cliente que sigue. */
    public function siguientePasoCliente(): string
    {
        if ($this->sin_reparar && $this->estado === self::LISTA_DEVOLUCION && ! $this->siguiente_paso) {
            return 'Nos pondremos en contacto para coordinar la devolución de tu equipo.';
        }

        return $this->siguiente_paso ?: (self::ESTADOS[$this->estado][3] ?? '');
    }

    /** Lo que sigue para el equipo de MediBuy. */
    public function siguienteAccion(): string
    {
        return match ($this->estado) {
            self::RECIBIDA => 'Asignar a un ingeniero',
            self::ASIGNADA => 'El ingeniero inicia el diagnóstico',
            self::EN_DIAGNOSTICO => 'Terminar y publicar el diagnóstico',
            self::DIAGNOSTICO_PUBLICADO => 'Preparar y enviar el presupuesto',
            self::ESPERANDO_DECISION => 'El cliente decide el presupuesto',
            self::APROBADA => 'El ingeniero inicia la reparación',
            self::RECHAZADA => 'Preparar la devolución sin reparar',
            self::EN_REPARACION => $this->regresadaDeValidacion() ? 'Corregir lo que observó validación' : 'Terminar la reparación y mandarla a validación',
            self::ESPERA_REFACCION => 'Esperando refacción'.($this->espera_fecha_estimada ? ' (estimada '.$this->espera_fecha_estimada->format('d/m/Y').')' : ''),
            self::AMPLIACION_PENDIENTE => 'El cliente decide el trabajo adicional',
            self::EN_VALIDACION => 'Validación técnica: pruebas de salida',
            self::LISTA_DEVOLUCION => match (true) {
                $this->sin_reparar && ! $this->venta && ! $this->sin_cargos => 'Cobrar el diagnóstico (o cerrar sin cargos) y devolver el equipo',
                ! $this->venta && ! $this->sin_cargos => 'Generar la venta (o cerrar sin cargos) y coordinar la devolución',
                $this->estado_entrega === 'enviado' => 'Confirmar que el cliente lo recibió',
                default => $this->sin_reparar ? 'Devolver el equipo al cliente' : 'Entregar el equipo',
            },
            self::ENTREGADA => $this->saldo() > 0 ? 'Cobrar el saldo pendiente' : 'Orden cerrada',
            self::CANCELADA => 'Sin acciones',
            default => '—',
        };
    }

    /** Clase de cada etapa en la barra: hecho, actual o pendiente. */
    public function pasos(): array
    {
        $pasos = self::PASOS;
        if ($this->sin_reparar) {
            // El proceso terminó antes: no se marcan como hechas etapas que no pasaron.
            unset($pasos['Reparación'], $pasos['Validación']);
            if ($this->sin_cargos && $this->estado !== self::ENTREGADA) {
                unset($pasos['Cobranza']);
            }
            if (! $this->diagnostico_publicado_en) {
                unset($pasos['Diagnóstico']);
            }
            if ($this->presupuestos->where('estado', '!=', PresupuestoServicio::BORRADOR)->isEmpty()) {
                unset($pasos['Presupuesto']);
            }
        }
        $etapas = array_keys($pasos);
        $actual = null;
        foreach ($pasos as $nombre => $estados) {
            if (in_array($this->estado, $estados, true)) {
                $actual = array_search($nombre, $etapas, true);
            }
        }

        $salida = [];
        foreach ($etapas as $i => $nombre) {
            $salida[$nombre] = $actual === null ? '' : ($i < $actual ? 'hecho' : ($i === $actual ? 'actual' : ''));
        }

        return $salida;
    }

    public function cancelada(): bool
    {
        return $this->estado === self::CANCELADA;
    }

    public function diagnosticoEditable(): bool
    {
        return in_array($this->estado, [self::ASIGNADA, self::EN_DIAGNOSTICO], true);
    }

    /** Ya publicado, pero la orden sigue abierta: se puede corregir. */
    public function diagnosticoCorregible(): bool
    {
        return $this->diagnostico_publicado_en !== null && ! $this->sin_reparar
            && ! in_array($this->estado, [self::ENTREGADA, self::CANCELADA], true);
    }

    /** "Olympus CV-190 · 7XXXXXX" */
    public function equipoTexto(): string
    {
        $e = $this->equipo;
        $nombre = trim(($e->marca ?? '').' '.($e->modelo ?? '')) ?: ($e->tipo ?? 'Equipo');

        return $nombre.($e?->serie ? ' · '.$e->serie : '');
    }

    public function clienteTexto(): string
    {
        return trim(($this->customer->nombre ?? '').' '.($this->customer->apellido ?? '')) ?: 'Sin cliente';
    }

    public function accesoriosTexto(): array
    {
        $a = $this->accesorios ?? [];
        $lista = array_map(fn ($k) => self::ACCESORIOS[$k] ?? $k, $a['marcados'] ?? []);
        if (filled($a['otros'] ?? null)) {
            $lista[] = $a['otros'];
        }

        return $lista;
    }

    public function urlCliente(): string
    {
        return route('publico.servicio', $this->public_token);
    }
}
