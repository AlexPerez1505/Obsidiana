<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una prueba del diagnóstico (o, más adelante, de la validación técnica). */
class OrdenServicioPrueba extends Model
{
    public const RESULTADOS = ['ok' => 'Pasa', 'falla' => 'Falla', 'na' => 'No aplica'];

    protected $table = 'orden_servicio_pruebas';

    protected $fillable = ['orden_servicio_id', 'validacion_id', 'etapa', 'prueba', 'resultado', 'observacion', 'user_id'];

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
