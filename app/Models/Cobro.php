<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un cobro es dinero que ya entró. Se puede corregir solo en las primeras
 * 24 horas desde que se registró (queda en la bitácora qué cambió); después
 * únicamente se cancela y se registra de nuevo.
 */
class Cobro extends Model
{
    /** Horas, desde que se registró, en las que todavía se puede editar. */
    public const HORAS_EDICION = 24;

    public const METODOS = [
        'transferencia' => 'Transferencia',
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'deposito' => 'Depósito',
        'cheque' => 'Cheque',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'venta_id', 'venta_pago_id', 'folio', 'fecha', 'monto',
        'metodo', 'referencia', 'desglose', 'nota', 'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'desglose' => 'array',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    /** Primera parcialidad del plan a la que se aplicó (la de partida), si aplica a alguna. */
    public function parcialidad(): BelongsTo
    {
        return $this->belongsTo(VentaPago::class, 'venta_pago_id');
    }

    /** Cómo se repartió este cobro entre los pagos del calendario. */
    public function aplicaciones(): HasMany
    {
        return $this->hasMany(CobroAplicacion::class)->orderBy('id');
    }

    /** Cuánto de este cobro ya cayó en pagos del calendario. */
    public function aplicado(): float
    {
        return round((float) $this->aplicaciones->sum('monto'), 2);
    }

    /** Lo cobrado que ningún pago del calendario ha recibido todavía. */
    public function sinAplicar(): float
    {
        return max(0, round((float) $this->monto - $this->aplicado(), 2));
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(CobroEvidencia::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /** ¿Sigue dentro de las 24 horas para editarlo? */
    public function editable(): bool
    {
        return $this->created_at !== null
            && $this->created_at->gt(now()->subHours(self::HORAS_EDICION));
    }

    /** Hasta cuándo se puede editar. */
    public function editableHasta(): ?\Illuminate\Support\Carbon
    {
        return $this->created_at?->copy()->addHours(self::HORAS_EDICION);
    }

    public function metodoLabel(): string
    {
        // Pago dividido: "Efectivo $5,000.00 + Transferencia $5,000.00".
        if ($this->desglose) {
            return \App\Support\FormasDePago::texto($this->desglose);
        }

        return self::METODOS[$this->metodo] ?? ucfirst($this->metodo);
    }

    /** Folio consecutivo por año: REC-2026-0001 */
    public static function siguienteFolio(): string
    {
        $anio = now()->year;

        $ultimo = static::where('folio', 'like', "REC-{$anio}-%")
            ->orderByDesc('folio')
            ->value('folio');

        $consecutivo = $ultimo ? ((int) substr($ultimo, -4)) + 1 : 1;

        return sprintf('REC-%d-%04d', $anio, $consecutivo);
    }
}
