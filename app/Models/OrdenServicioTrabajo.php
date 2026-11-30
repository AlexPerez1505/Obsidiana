<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trabajo realizado o refacción usada durante la reparación. */
class OrdenServicioTrabajo extends Model
{
    protected $table = 'orden_servicio_trabajos';

    protected $fillable = ['orden_servicio_id', 'tipo', 'descripcion', 'cantidad', 'refaccion_id', 'user_id'];

    protected $casts = ['cantidad' => 'decimal:2'];

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
