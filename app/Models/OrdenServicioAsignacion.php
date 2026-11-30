<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historial de a quién se le asignó la orden, quién lo hizo y a quién se le quitó. */
class OrdenServicioAsignacion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'orden_servicio_asignaciones';

    protected $fillable = ['orden_servicio_id', 'ingeniero_id', 'anterior_id', 'asignada_por', 'nota'];

    public function ingeniero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ingeniero_id');
    }

    public function anterior(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anterior_id');
    }

    public function asignadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignada_por');
    }
}
