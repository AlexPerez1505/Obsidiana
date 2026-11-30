<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una validación técnica (pruebas de salida): pasa o regresa al ingeniero. */
class OrdenServicioValidacion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'orden_servicio_validaciones';

    protected $fillable = ['orden_servicio_id', 'resultado', 'observaciones', 'firma_path', 'user_id'];

    protected $casts = ['created_at' => 'datetime'];

    public function validador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pruebas(): HasMany
    {
        return $this->hasMany(OrdenServicioPrueba::class, 'validacion_id')->orderBy('id');
    }

    public function aprobada(): bool
    {
        return $this->resultado === 'aprobada';
    }
}
