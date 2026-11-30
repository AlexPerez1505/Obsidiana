<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto o archivo de una orden. Solo las marcadas como públicas las ve el cliente. */
class OrdenServicioEvidencia extends Model
{
    protected $table = 'orden_servicio_evidencias';

    protected $fillable = ['orden_servicio_id', 'etapa', 'momento', 'path', 'nombre', 'mime', 'publica', 'user_id'];

    public const MOMENTOS = ['antes' => 'Antes', 'durante' => 'Durante', 'despues' => 'Después'];

    protected $casts = ['publica' => 'boolean'];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
