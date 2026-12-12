<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Módulo (tema) dentro del trabajo de un espacio: agrupa tareas y materiales. */
class MkModulo extends Model
{
    protected $table = 'mk_modulos';

    protected $fillable = ['espacio_id', 'nombre', 'orden'];

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(MkEspacio::class, 'espacio_id');
    }

    public function publicaciones(): HasMany
    {
        return $this->hasMany(MkPublicacion::class, 'modulo_id');
    }
}
