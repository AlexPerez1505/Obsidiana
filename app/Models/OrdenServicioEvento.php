<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bitácora de la orden: quién hizo qué y cuándo. Las marcadas como públicas
 * forman la línea de tiempo que ve el cliente. No se editan ni se borran.
 */
class OrdenServicioEvento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'orden_servicio_eventos';

    protected $fillable = ['orden_servicio_id', 'user_id', 'tipo', 'de_estado', 'a_estado', 'descripcion', 'publico', 'datos'];

    protected $casts = ['publico' => 'boolean', 'datos' => 'array', 'created_at' => 'datetime'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
