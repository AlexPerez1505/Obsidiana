<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ajustes de cada persona en los espacios de Marketing (por ahora: recibir correos). */
class MkAjuste extends Model
{
    protected $table = 'mk_ajustes';

    protected $fillable = ['user_id', 'correo'];

    protected function casts(): array
    {
        return ['correo' => 'boolean'];
    }

    public static function correoActivo(int $userId): bool
    {
        return (bool) (static::where('user_id', $userId)->value('correo') ?? true);
    }
}
