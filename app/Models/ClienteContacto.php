<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Persona del cliente que puede autorizar trabajos y recibir avisos. */
class ClienteContacto extends Model
{
    protected $table = 'cliente_contactos';

    protected $fillable = ['customer_id', 'nombre', 'puesto', 'telefono', 'correo', 'autoriza', 'recibe_avisos', 'activo'];

    protected $casts = ['autoriza' => 'boolean', 'recibe_avisos' => 'boolean', 'activo' => 'boolean'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
