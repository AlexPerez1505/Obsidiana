<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Comentario del espacio (en una publicación) o privado (en una entrega). */
class MkComentario extends Model
{
    protected $table = 'mk_comentarios';

    protected $fillable = ['publicacion_id', 'task_id', 'user_id', 'texto'];

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
