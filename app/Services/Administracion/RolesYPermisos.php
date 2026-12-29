<?php

namespace App\Services\Administracion;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\CatalogoPermisos;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Qué puede hacer cada rol (y, por excepción, cada usuario).
 *
 * El catálogo vive en código (CatalogoPermisos): aquí no se inventan ni se
 * borran permisos, solo se reparten. Toda llave que llega se filtra contra
 * el catálogo antes de guardarse, venga de la web o de la API.
 */
class RolesYPermisos
{
    /** El rol de administrador no se toca: siempre puede todo. */
    public const INTOCABLE = User::ROL_ADMIN;

    public const MENSAJE_INTOCABLE = 'El administrador siempre puede todo.';
    public const MENSAJE_NO_SE_ELIMINA = 'El administrador no se puede eliminar.';

    public static function reglasAlta(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:60',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('roles', 'name'),
            ],
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public const MENSAJES_ALTA = [
        'name.regex' => 'La clave va en minúsculas, sin espacios ni acentos (ej. jefe_almacen).',
        'name.unique' => 'Ya existe un rol con esa clave.',
    ];

    public const REGLAS_EDICION = [
        'label' => ['required', 'string', 'max:120'],
        'description' => ['nullable', 'string', 'max:255'],
        'is_active' => ['nullable', 'boolean'],
        'permisos' => ['nullable', 'array'],
        'permisos.*' => ['string'],
    ];

    public function esIntocable(Role $role): bool
    {
        return $role->name === self::INTOCABLE;
    }

    public function crear(array $datos): Role
    {
        return Role::create([
            'name' => $datos['name'],
            'label' => $datos['label'],
            'description' => $datos['description'] ?? null,
            'is_active' => true,
        ]);
    }

    /**
     * Guarda nombre, descripción, si está activo y exactamente los permisos
     * marcados. Devuelve las llaves que sí se guardaron.
     *
     * @return Collection<int, string>
     */
    public function actualizar(Role $role, array $datos, bool $activo): Collection
    {
        $validos = self::filtrar($datos['permisos'] ?? []);

        $role->update([
            'label' => $datos['label'],
            'description' => $datos['description'] ?? null,
            'is_active' => $activo,
        ]);

        $role->permissions()->sync($this->idsDe($validos));

        return $validos;
    }

    /**
     * Por qué no se puede eliminar (null = sí se puede). Si hay gente con
     * el rol, primero hay que moverla a otro: si no, se quedarían sin
     * permisos de golpe.
     */
    public function rechazoAlEliminar(Role $role): ?string
    {
        $cuantos = $role->users()->count();

        return $cuantos > 0
            ? "«{$role->label}» lo tienen {$cuantos} usuario(s). Cámbialos de rol antes de eliminarlo."
            : null;
    }

    public function eliminar(Role $role): void
    {
        $role->permissions()->detach();
        $role->delete();
    }

    /**
     * Deja al usuario exactamente con estos permisos directos (los que no
     * le llegan por rol). Devuelve las llaves que sí se guardaron.
     *
     * @return Collection<int, string>
     */
    public function sincronizarDeUsuario(User $user, array $llaves): Collection
    {
        $validos = self::filtrar($llaves);

        $user->permissions()->sync($this->idsDe($validos));
        $user->olvidarPermisos();

        return $validos;
    }

    /**
     * Lo que sus roles activos le dan a esta cuenta, sin contar sus ajustes.
     *
     * @return Collection<int, string>
     */
    public function delRol(User $user): Collection
    {
        return $user->roles()->where('is_active', true)->with('permissions')->get()
            ->flatMap(fn (Role $r) => $r->permissions->pluck('name'))
            ->unique()->values();
    }

    /**
     * Deja a la cuenta con exactamente estos permisos.
     *
     * Solo se anota lo que difiere de sus roles: un permiso que el rol no da
     * queda como concedido (1) y uno que el rol da pero se le quitó queda como
     * quitado (0). Lo que coincide con el rol no se guarda, así sigue los
     * cambios futuros del rol.
     *
     * @return array{extras: Collection<int, string>, quitados: Collection<int, string>}
     */
    public function ajustarUsuario(User $user, array $deseados): array
    {
        $deseados = self::filtrar($deseados);
        $delRol = $this->delRol($user);
        $this->asegurarEnBase($deseados);
        $ids = Permission::whereIn('name', CatalogoPermisos::llaves())->pluck('id', 'name');

        $extras = $deseados->diff($delRol)->values();
        $quitados = $delRol->diff($deseados)->filter(fn ($p) => $ids->has($p))->values();

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $ids, $extras, $quitados) {
            $user->permissions()->sync(
                $extras->mapWithKeys(fn ($p) => [$ids[$p] => ['concedido' => true]])->all()
                + $quitados->mapWithKeys(fn ($p) => [$ids[$p] => ['concedido' => false]])->all()
            );
        });
        $user->olvidarPermisos();

        return ['extras' => $extras, 'quitados' => $quitados];
    }

    /** Borra sus ajustes: vuelve a tener justo lo que dan sus roles. */
    public function restablecerUsuario(User $user): void
    {
        $user->permissions()->detach();
        $user->olvidarPermisos();
    }

    /**
     * Solo las llaves que existen en el catálogo: una inventada no se
     * guarda.
     *
     * @return Collection<int, string>
     */
    public static function filtrar(iterable $llaves): Collection
    {
        return collect($llaves)
            ->filter(fn ($p) => is_string($p) && CatalogoPermisos::existe($p))
            ->unique()
            ->values();
    }

    /**
     * Ids en la tabla de permisos. La llena `permisos:sincronizar`, pero si
     * se subió código nuevo sin correrlo, lo marcado se perdía sin avisar:
     * por eso aquí se da de alta lo que falte.
     */
    private function idsDe(Collection $llaves): Collection
    {
        $this->asegurarEnBase($llaves);

        return Permission::whereIn('name', $llaves)->pluck('id');
    }

    /** Da de alta las llaves del catálogo que todavía no están en la base. */
    private function asegurarEnBase(Collection $llaves): void
    {
        $faltan = $llaves->diff(Permission::whereIn('name', $llaves)->pluck('name'));

        foreach ($faltan as $llave) {
            Permission::firstOrCreate(['name' => $llave], ['label' => CatalogoPermisos::etiqueta($llave)]);
        }
    }
}
