<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prueba de salida que el taller exige para un tipo de equipo (o para todos). */
class CriterioValidacion extends Model
{
    protected $table = 'criterios_validacion';

    protected $fillable = ['equipment_type_id', 'criterio', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class, 'equipment_type_id');
    }

    /** Los que aplican a un tipo de equipo: los generales más los de su tipo. */
    public function scopeParaTipo(Builder $q, ?int $tipoId): Builder
    {
        return $q->where('activo', true)
            ->where(fn ($w) => $w->whereNull('equipment_type_id')->when($tipoId, fn ($x) => $x->orWhere('equipment_type_id', $tipoId)))
            ->orderByRaw('equipment_type_id IS NULL DESC')->orderBy('orden')->orderBy('id');
    }
}
