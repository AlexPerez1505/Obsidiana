<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lo que se publica en un espacio: una tarea (se asigna y se entrega), un
 * material (solo consulta) o un aviso (va al tablón).
 */
class MkPublicacion extends Model
{
    protected $table = 'mk_publicaciones';

    protected $fillable = [
        'espacio_id', 'modulo_id', 'tipo', 'titulo', 'instrucciones', 'adjuntos', 'vence_en',
        'categoria', 'plataformas', 'prioridad', 'revisor_id', 'orden', 'created_by',
    ];

    protected function casts(): array
    {
        return ['adjuntos' => 'array', 'plataformas' => 'array', 'vence_en' => 'datetime'];
    }

    public const TIPOS = ['tarea' => 'Tarea', 'material' => 'Material', 'aviso' => 'Aviso'];

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(MkEspacio::class, 'espacio_id');
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(MkModulo::class, 'modulo_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisor_id');
    }

    /** Una entrega (fila de tasks) por persona asignada. */
    public function entregas(): HasMany
    {
        return $this->hasMany(Task::class, 'publicacion_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(MkComentario::class, 'publicacion_id')->orderBy('id');
    }

    public function esTarea(): bool
    {
        return $this->tipo === 'tarea';
    }

    public function vencida(): bool
    {
        return $this->vence_en !== null && $this->vence_en->isPast();
    }
}
