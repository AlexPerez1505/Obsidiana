<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/**
 * Desde la ficha del usuario se corrigen nombre, correo y contraseña.
 * Con usuarios.editar se edita a cualquiera menos a un administrador.
 */
class EditarCuentaUsuarioTest extends TestCase
{
    use DatabaseTransactions, UsaApi;

    private function editar(User $quien, User $user, array $datos)
    {
        return $this->actingAs($quien)
            ->from(route('admin.users.show', $user))
            ->put(route('admin.users.cuenta', $user), $datos);
    }

    public function test_cambia_nombre_y_correo_sin_tocar_la_contrasena(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $user = $this->usuarioApi([], false, ['name' => 'JUAN', 'email' => 'juan@prueba.test', 'password' => 'vieja12345']);

        $this->editar($rh, $user, ['name' => '  JUAN   PÉREZ ', 'email' => 'Juan.Perez@Prueba.TEST', 'password' => '', 'password_confirmation' => ''])
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('JUAN PÉREZ', $user->name);
        $this->assertSame('juan.perez@prueba.test', $user->email);
        $this->assertTrue(Hash::check('vieja12345', $user->password));
    }

    public function test_cambia_la_contrasena_y_cierra_sus_sesiones(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $user = $this->usuarioApi();
        $user->createToken('app');
        DB::table('sessions')->insert(['id' => 'ses-prueba', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->editar($rh, $user, ['name' => $user->name, 'email' => $user->email, 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-1', $user->refresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'ses-prueba']);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_valida_correo_repetido_y_confirmacion(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $otro = $this->usuarioApi([], false, ['email' => 'ocupado@prueba.test']);
        $user = $this->usuarioApi();

        $this->editar($rh, $user, ['name' => 'X', 'email' => 'OCUPADO@prueba.test', 'password' => 'abcdefgh', 'password_confirmation' => 'otra-cosa'])
            ->assertSessionHasErrorsIn('cuenta', ['email', 'password']);

        $this->assertNotSame('ocupado@prueba.test', $user->refresh()->email);
        $this->assertNotNull($otro);
    }

    public function test_sin_admin_no_edita_a_un_administrador(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $admin = $this->usuarioApi([], true, ['email' => 'jefe@prueba.test']);

        $this->editar($rh, $admin, ['name' => 'X', 'email' => 'tomado@prueba.test', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            ->assertSessionHasErrors('cuenta');

        $this->assertSame('jefe@prueba.test', $admin->refresh()->email);
    }

    public function test_un_admin_si_edita_a_otro_administrador(): void
    {
        $admin = $this->usuarioApi([], true);
        $otroAdmin = $this->usuarioApi([], true);

        $this->editar($admin, $otroAdmin, ['name' => 'NUEVO NOMBRE', 'email' => $otroAdmin->email, 'password' => '', 'password_confirmation' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('NUEVO NOMBRE', $otroAdmin->refresh()->name);
    }

    public function test_sin_permiso_no_entra(): void
    {
        $cualquiera = $this->usuarioApi(['usuarios.ver']);
        $user = $this->usuarioApi();

        $this->editar($cualquiera, $user, ['name' => 'X', 'email' => 'x@prueba.test'])->assertForbidden();
    }

    public function test_la_ficha_muestra_el_boton_y_la_ventana(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $user = $this->usuarioApi();

        $this->actingAs($rh)->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee('Editar nombre, correo o contraseña')
            ->assertSee('id="ucModal"', false);
    }

    public function test_la_ventana_datos_del_usuario_cambia_nombre_correo_y_contrasena(): void
    {
        $admin = $this->usuarioApi([], true);
        $user = $this->usuarioApi([], false, ['name' => 'JENNIFER', 'email' => 'jen@prueba.test', 'position' => 'Ventas']);

        $this->actingAs($admin)->from(route('admin.users.index'))
            ->post(route('admin.users.hrProfile.update'), [
                'user_id' => $user->id, 'name' => 'JENNIFER ORDAZ', 'email' => 'JEN.ORDAZ@prueba.test',
                'password' => 'clave-nueva-9', 'password_confirmation' => 'clave-nueva-9', 'position' => 'Ventas',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('JENNIFER ORDAZ', $user->name);
        $this->assertSame('jen.ordaz@prueba.test', $user->email);
        $this->assertTrue(Hash::check('clave-nueva-9', $user->password));
        $this->assertSame('Ventas', $user->position);
    }

    public function test_la_ventana_no_deja_cambiar_la_cuenta_de_un_admin_sin_ser_admin(): void
    {
        $rh = $this->usuarioApi(['usuarios.ver', 'usuarios.editar']);
        $admin = $this->usuarioApi([], true, ['name' => 'JEFE', 'email' => 'jefe2@prueba.test']);

        $this->actingAs($rh)->from(route('admin.users.index'))
            ->post(route('admin.users.hrProfile.update'), ['user_id' => $admin->id, 'name' => 'OTRO', 'email' => 'jefe2@prueba.test'])
            ->assertSessionHasErrors('cuenta');

        $this->assertSame('JEFE', $admin->refresh()->name);
    }

    public function test_la_lista_trae_los_campos_de_cuenta(): void
    {
        $admin = $this->usuarioApi(['usuarios.ver', 'usuarios.editar'], true);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('id="rh_password"', false)
            ->assertSee('data-email="'.$admin->email.'"', false);
    }
}
