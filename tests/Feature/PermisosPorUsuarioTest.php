<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * En la pantalla de permisos de una cuenta se le puede quitar algo que da
 * su rol, darle algo extra y volver a dejarla como el rol.
 */
class PermisosPorUsuarioTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('permisos:sincronizar');
        $this->admin = User::factory()->create(['is_admin' => true, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $this->user = User::factory()->create(['is_admin' => false, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $rol = Role::create(['name' => 'prueba_pu_'.uniqid(), 'label' => 'Ventas prueba', 'is_active' => true]);
        $rol->permissions()->attach(Permission::whereIn('name', ['clientes.ver', 'clientes.crear'])->pluck('id'));
        $this->user->roles()->attach($rol);
    }

    private function guardar(array $permisos)
    {
        return $this->actingAs($this->admin)
            ->from(route('configuracion.usuarios.permisos', $this->user))
            ->post(route('configuracion.usuarios.permisos.update', $this->user), ['modo' => 'efectivos', 'permisos' => $permisos]);
    }

    public function test_quita_uno_del_rol_y_da_uno_extra(): void
    {
        $this->guardar(['clientes.ver', 'cotizaciones.ver'])->assertRedirect()->assertSessionHas('status');

        $u = $this->user->fresh();
        $this->assertTrue($u->hasPermission('clientes.ver'));
        $this->assertFalse($u->hasPermission('clientes.crear'));
        $this->assertTrue($u->hasPermission('cotizaciones.ver'));
        // Lo que coincide con el rol no se anota.
        $this->assertSame(2, $u->permissions()->count());
    }

    public function test_se_puede_volver_a_poner_lo_quitado(): void
    {
        $this->guardar(['clientes.ver']);
        $this->assertFalse($this->user->fresh()->hasPermission('clientes.crear'));

        $this->guardar(['clientes.ver', 'clientes.crear']);
        $u = $this->user->fresh();
        $this->assertTrue($u->hasPermission('clientes.crear'));
        $this->assertSame(0, $u->permissions()->count());
    }

    public function test_restablecer_borra_los_ajustes(): void
    {
        $this->guardar(['cotizaciones.ver']);
        $this->actingAs($this->admin)->post(route('configuracion.usuarios.permisos.update', $this->user), ['restablecer' => 1])->assertRedirect();

        $u = $this->user->fresh();
        $this->assertSame(0, $u->permissions()->count());
        $this->assertTrue($u->hasPermission('clientes.crear'));
        $this->assertFalse($u->hasPermission('cotizaciones.ver'));
    }

    public function test_la_pantalla_marca_lo_quitado_y_lo_extra(): void
    {
        $this->guardar(['clientes.ver', 'cotizaciones.ver']);

        $this->actingAs($this->admin)->get(route('configuracion.usuarios.permisos', $this->user))
            ->assertRedirect(route('admin.users.show', $this->user).'?permisos=1');

        $this->get(route('admin.users.show', $this->user))
            ->assertOk()
            ->assertSee('id="pmModal"', false)
            ->assertSee('data-abrir-permisos', false)
            ->assertSee('Ventas prueba')
            ->assertSee('Quitado')
            ->assertSee('Extra')
            ->assertSee('name="modo" value="efectivos"', false);
    }

    public function test_sin_permiso_de_roles_no_entra(): void
    {
        $otro = User::factory()->create(['is_admin' => false, 'status' => User::STATUS_APPROVED, 'approved_at' => now()]);
        $this->actingAs($otro)->post(route('configuracion.usuarios.permisos.update', $this->user), ['modo' => 'efectivos', 'permisos' => []])
            ->assertForbidden();
        $this->assertTrue($this->user->fresh()->hasPermission('clientes.crear'));
    }
}
