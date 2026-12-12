<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Espacio de trabajo de Marketing (como una clase): tablón, trabajo por
 * módulos, personas y entregas.
 */
class MkEspacio extends Model
{
    protected $table = 'mk_espacios';

    protected $fillable = ['nombre', 'descripcion', 'color', 'archivado', 'es_general', 'created_by'];

    protected function casts(): array
    {
        return ['archivado' => 'boolean', 'es_general' => 'boolean'];
    }

    /** Colores para la portada de cada espacio. */
    public const COLORES = ['#2563eb', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#0891b2', '#475569', '#b45309'];

    public function personas(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mk_espacio_miembros', 'espacio_id', 'user_id')
            ->withPivot('rol')->withTimestamps();
    }

    public function responsables(): BelongsToMany
    {
        return $this->personas()->wherePivot('rol', 'responsable');
    }

    public function miembros(): BelongsToMany
    {
        return $this->personas()->wherePivot('rol', 'miembro');
    }

    public function modulos(): HasMany
    {
        return $this->hasMany(MkModulo::class, 'espacio_id')->orderBy('orden')->orderBy('id');
    }

    public function publicaciones(): HasMany
    {
        return $this->hasMany(MkPublicacion::class, 'espacio_id');
    }

    public function tareas(): HasMany
    {
        return $this->hasMany(Task::class, 'espacio_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Espacios que ve esta persona: los suyos; quien aprueba ve todos. */
    public function scopeVisiblesPara(Builder $q, User $u): Builder
    {
        if ($u->can('marketing.aprobar')) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('created_by', $u->id)
            ->orWhereHas('personas', fn ($p) => $p->where('users.id', $u->id)));
    }

    public function rolDe(User $u): ?string
    {
        return $this->personas->firstWhere('id', $u->id)?->pivot->rol;
    }

    /** Publica, asigna y revisa: responsables, quien lo creó y quien aprueba en Marketing. */
    public function gestiona(User $u): bool
    {
        return $u->can('marketing.aprobar') || (int) $this->created_by === (int) $u->id || $this->rolDe($u) === 'responsable';
    }

    public function puedeVer(User $u): bool
    {
        return $this->gestiona($u) || $this->rolDe($u) !== null;
    }

    public static function general(): ?self
    {
        return static::where('es_general', true)->first();
    }
}
