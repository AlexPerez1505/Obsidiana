<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A quién le toca un aviso cuando no hay una persona concreta.
 *
 * No se usa can(): el administrador puede todo, y preguntando así le
 * llegaban los avisos de todos los módulos. Aquí cuenta quien tiene el
 * permiso marcado (por su rol o a su nombre), sea o no administrador.
 */
class Destinatarios
{
    /**
     * Cuentas activas con ese permiso marcado. Si nadie lo tiene, los
     * administradores: un pendiente no puede quedarse sin dueño.
     *
     * @return Collection<int, User>
     */
    public static function conPermiso(string $permiso): Collection
    {
        $activos = User::query()->where('status', User::STATUS_APPROVED)->get();
        $encargados = $activos->filter(fn (User $u) => $u->permisosEfectivos()->contains($permiso))->values();

        return $encargados->isNotEmpty() ? $encargados : $activos->filter(fn (User $u) => $u->isAdmin())->values();
    }
}
