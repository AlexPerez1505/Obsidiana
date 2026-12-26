<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Presupuesto de una orden de servicio técnico. La base (P1, P2…) es el
 * trabajo propuesto tras el diagnóstico; una ampliación (A1, A2…) agrega
 * trabajo que apareció al reparar, sin tocar lo ya aprobado. Una vez
 * enviado ya no se edita: se sustituye por una versión nueva.
 */
class PresupuestoServicio extends Model
{
    public const BORRADOR = 'borrador';
    public const ENVIADO = 'enviado';
    public const APROBADO = 'aprobado';
    public const RECHAZADO = 'rechazado';
    public const VENCIDO = 'vencido';
    public const SUSTITUIDO = 'sustituido';
    public const CANCELADO = 'cancelado';

    public const ESTADOS = [
        self::BORRADOR => ['Borrador', 'plain'],
        self::ENVIADO => ['Enviado al cliente', 'warn'],
        self::APROBADO => ['Aprobado', 'ok'],
        self::RECHAZADO => ['Rechazado', 'danger'],
        self::VENCIDO => ['Vencido', 'plain'],
        self::SUSTITUIDO => ['Sustituido', 'plain'],
        self::CANCELADO => ['Cancelado', 'plain'],
    ];

    public const IVA = 0.16;

    protected $table = 'presupuestos_servicio';

    protected $fillable = [
        'orden_servicio_id', 'folio', 'tipo', 'version', 'sustituye_a_id', 'estado', 'aplica_iva', 'subtotal', 'iva', 'total',
        'vigencia_hasta', 'plazo_dias', 'condiciones', 'nota_cliente', 'created_by', 'enviado_por', 'enviado_en', 'decidido_en',
    ];

    protected $casts = [
        'aplica_iva' => 'boolean',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'total' => 'decimal:2',
        'vigencia_hasta' => 'date',
        'enviado_en' => 'datetime',
        'decidido_en' => 'datetime',
    ];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function conceptos(): HasMany
    {
        return $this->hasMany(PresupuestoConcepto::class, 'presupuesto_id')->orderBy('orden')->orderBy('id');
    }

    public function decisiones(): HasMany
    {
        return $this->hasMany(PresupuestoDecision::class, 'presupuesto_id')->latest('id');
    }

    public function decision(): HasOne
    {
        return $this->hasOne(PresupuestoDecision::class, 'presupuesto_id')->latestOfMany();
    }

    public function sustituye(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sustituye_a_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function esAmpliacion(): bool
    {
        return $this->tipo === 'ampliacion';
    }

    public function editable(): bool
    {
        return $this->estado === self::BORRADOR;
    }

    /** Enviado y con vigencia: el cliente lo puede aprobar o rechazar. */
    public function respondible(): bool
    {
        return $this->estado === self::ENVIADO && ! $this->venceYa();
    }

    /** Enviado, sin respuesta y ya pasó la fecha de vigencia. */
    public function venceYa(): bool
    {
        return $this->estado === self::ENVIADO && $this->vigencia_hasta && $this->vigencia_hasta->lt(today());
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado][0] ?? $this->estado;
    }

    public function estadoTono(): string
    {
        return self::ESTADOS[$this->estado][1] ?? 'plain';
    }

    public function nombre(): string
    {
        return ($this->esAmpliacion() ? 'Trabajo adicional' : 'Presupuesto').' '.$this->folio;
    }

    /** Recalcula importes y totales a partir de los conceptos. */
    public function recalcular(): void
    {
        $subtotal = 0;
        foreach ($this->conceptos()->get() as $c) {
            $importe = round((float) $c->cantidad * (float) $c->precio_unitario, 2);
            if ((float) $c->importe !== $importe) {
                $c->update(['importe' => $importe]);
            }
            $subtotal += $importe;
        }
        $iva = $this->aplica_iva ? round($subtotal * self::IVA, 2) : 0;
        $this->update(['subtotal' => $subtotal, 'iva' => $iva, 'total' => $subtotal + $iva]);
    }
}
