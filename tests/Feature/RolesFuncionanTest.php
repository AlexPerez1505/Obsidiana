<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\CatalogoPermisos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Que lo que se marca en Roles y permisos de verdad se cumpla. */
class RolesFuncionanTest extends TestCase
{
    use DatabaseTransactions;

    private function usuario(array $atributos = []): User
    {
        return User::factory()->create($atributos + ['status' => User::STATUS_APPROVED, 'approved_at' => now()]);
    }

    private function rol(array $permisos = [], bool $activo = true): Role
    {
        $rol = Role::create(['name' => 'prueba_'.uniqid(), 'label' => 'Prueba', 'is_active' => $activo]);
        foreach ($permisos as $p) {
            $rol->permissions()->attach(Permission::firstOrCreate(['name' => $p], ['label' => $p])->id);
        }

        return $rol;
    }

    public function test_marcar_un_permiso_que_falta_en_la_base_no_se_pierde(): void
    {
        $llaves = ['clientes.ver', 'clientes.ver_todos', 'cotizaciones.crear'];
        Permission::whereIn('name', $llaves)->delete();
        $rol = $this->rol();
        $user = $this->usuario();
        $user->roles()->attach($rol);
        $admin = $this->usuario(['is_admin' => true]);

        $this->actingAs($admin)->put(route('configuracion.roles.update', $rol), ['label' => 'Prueba', 'is_active' => 1, 'permisos' => ['clientes.ver', 'clientes.ver_todos']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(User::find($user->id)->can('clientes.ver_todos'));

        // También como ajuste individual de la cuenta.
        $this->put(route('configuracion.roles.usuario.update', [$rol, $user]), ['permisos' => ['clientes.ver', 'cotizaciones.crear']])->assertRedirect();
        $user = User::find($user->id);
        $this->assertTrue($user->can('cotizaciones.crear'));
        $this->assertTrue($user->can('clientes.ver'));
        $this->assertFalse($user->can('clientes.ver_todos'), 'Se le quitó solo a esta cuenta');
    }

    public function test_desmarcar_a_la_cuenta_quita_lo_que_da_su_otro_rol(): void
    {
        $uno = $this->rol(['clientes.ver']);
        $dos = $this->rol(['ventas.ver']);
        $user = $this->usuario();
        $user->roles()->attach([$uno->id, $dos->id]);

        $this->actingAs($this->usuario(['is_admin' => true]))
            ->put(route('configuracion.roles.usuario.update', [$uno, $user]), ['permisos' => ['clientes.ver']])->assertRedirect();
        $user = User::find($user->id);
        $this->assertTrue($user->can('clientes.ver'));
        $this->assertFalse($user->can('ventas.ver'));
    }

    public function test_cada_permiso_abre_lo_que_su_menu_ofrece(): void
    {
        $fallas = [];
        foreach (array_merge([null], CatalogoPermisos::llaves()) as $permiso) {
            $user = $this->usuario();
            $user->roles()->attach($this->rol($permiso ? [$permiso] : []));
            $this->flushSession();
            $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
            preg_match_all('/<a[^>]*class="nav-item[^"]*"[^>]*href="(http[^"]+)"/', $html, $m);

            foreach (array_unique($m[1]) as $liga) {
                $estado = $this->get(html_entity_decode($liga))->getStatusCode();
                if ($estado !== 200) {
                    $fallas[] = ($permiso ?? 'sin permisos').': '.$liga.' → '.$estado;
                }
            }
        }

        $this->assertSame([], $fallas);
    }
}
