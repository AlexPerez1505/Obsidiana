<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trabajo realizado o refacción usada durante la reparación. */
class OrdenServicioTrabajo extends Model
{
    protected $table = 'orden_servicio_trabajos';

    protected $fillable = ['orden_servicio_id', 'tipo', 'descripcion', 'cantidad', 'refaccion_id', 'origen', 'llego_en', 'user_id'];

    protected $casts = ['cantidad' => 'decimal:2', 'llego_en' => 'datetime'];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
