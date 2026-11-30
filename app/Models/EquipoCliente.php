<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Expediente de un equipo del cliente: lo que se sabe de él y sus órdenes de servicio. */
class EquipoCliente extends Model
{
    protected $table = 'equipos_cliente';

    protected $fillable = ['customer_id', 'equipment_type_id', 'tipo', 'marca', 'modelo', 'serie', 'inventario_cliente', 'garantia_id', 'notas'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function garantia(): BelongsTo
    {
        return $this->belongsTo(Garantia::class);
    }

    public function ordenes(): HasMany
    {
        return $this->hasMany(OrdenServicio::class, 'equipo_cliente_id')->latest('id');
    }

    public function nombre(): string
    {
        return trim(($this->marca ?? '').' '.($this->modelo ?? '')) ?: $this->tipo;
    }
}
