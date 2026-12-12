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
        'espacio_id', 'modulo_id', 'tipo', 'estado', 'publicar_en', 'titulo', 'instrucciones', 'adjuntos', 'vence_en',
        'puntos', 'pregunta_tipo', 'opciones', 'ver_respuestas',
        'categoria', 'plataformas', 'prioridad', 'revisor_id', 'asignados', 'orden', 'created_by',
    ];

    protected function casts(): array
    {
        return ['adjuntos' => 'array', 'plataformas' => 'array', 'vence_en' => 'datetime', 'publicar_en' => 'datetime',
            'opciones' => 'array', 'asignados' => 'array', 'ver_respuestas' => 'boolean', 'puntos' => 'integer'];
    }

    public const TIPOS = ['tarea' => 'Tarea', 'pregunta' => 'Pregunta', 'material' => 'Material', 'aviso' => 'Aviso'];

    /** Lo que ya ven los miembros (los borradores y lo programado solo lo ven los responsables). */
    public function scopePublicadas(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('estado', 'publicada');
    }

    public function publicada(): bool
    {
        return $this->estado === 'publicada';
    }

    /** Tarea o pregunta: se asigna y cada persona entrega o responde. */
    public function asignable(): bool
    {
        return in_array($this->tipo, ['tarea', 'pregunta'], true);
    }

    public function esPregunta(): bool
    {
        return $this->tipo === 'pregunta';
    }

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
