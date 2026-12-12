<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Renglón de un presupuesto de servicio. El costo es interno. */
class PresupuestoConcepto extends Model
{
    public const CATEGORIAS = [
        'refaccion' => 'Refacción',
        'mano_obra' => 'Mano de obra',
        'diagnostico' => 'Diagnóstico',
        'flete' => 'Envío',
        'otro' => 'Otro',
    ];

    protected $table = 'presupuesto_servicio_conceptos';

    protected $fillable = ['presupuesto_id', 'categoria', 'refaccion_id', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'importe', 'orden'];

    protected $casts = ['cantidad' => 'decimal:2', 'precio_unitario' => 'decimal:2', 'costo_unitario' => 'decimal:2', 'importe' => 'decimal:2'];

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(PresupuestoServicio::class, 'presupuesto_id');
    }

    public function categoriaLabel(): string
    {
        return self::CATEGORIAS[$this->categoria] ?? $this->categoria;
    }
}
