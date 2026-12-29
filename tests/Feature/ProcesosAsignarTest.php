<?php

namespace Tests\Feature;

use App\Models\PiezaProceso;
use App\Models\Producto;
use App\Models\User;
use App\Notifications\ProcesoAsignado;
use App\Services\RutaDeProcesos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/**
 * En Procesos solo un administrador asigna una pieza a alguien; la persona
 * queda como responsable y le llega el aviso.
 */
class ProcesosAsignarTest extends TestCase
{
    use RefreshDatabase, UsaApi;

    private function paso(): PiezaProceso
    {
        $producto = Producto::create(['tipo_equipo' => 'Monitor', 'marca' => 'Mindray', 'modelo' => 'M-1', 'stock' => 0]);
        $producto->agregarUnidades(1, ['SN-AS1']);
        $pieza = $producto->seriales()->firstOrFail();
        app(RutaDeProcesos::class)->definir($pieza, ['mantenimiento']);

        return $pieza->procesos()->firstOrFail();
    }

    public function test_el_admin_ve_asignar_y_el_tecnico_no(): void
    {
        $this->paso();
        $tecnico = $this->usuarioApi(['procesos.ver', 'procesos.trabajar'], false, ['name' => 'TECNICO UNO']);

        $this->actingAs($this->usuarioApi([], true))
            ->get(route('inventory.procesos.index'))
            ->assertOk()
            ->assertSee('data-asignar="', false)
            ->assertSee('id="asModal"', false)
            ->assertSee('TECNICO UNO');

        $this->actingAs($tecnico)
            ->get(route('inventory.procesos.index'))
            ->assertOk()
            ->assertDontSee('data-asignar="', false)
            ->assertDontSee('id="asModal"', false);
    }

    public function test_el_admin_asigna_y_avisa(): void
    {
        Notification::fake();
        $paso = $this->paso();
        $admin = $this->usuarioApi([], true);
        $tecnico = $this->usuarioApi(['procesos.ver', 'procesos.trabajar']);

        $this->actingAs($admin)
            ->post(route('inventory.procesos.asignar', $paso), ['user_id' => $tecnico->id])
            ->assertRedirect()
            ->assertSessionHas('status');

        $paso->refresh();
        $this->assertSame($tecnico->id, $paso->responsable_id);
        $this->assertSame('pendiente', $paso->estado, 'Asignar no la pone en curso.');
        Notification::assertSentTo($tecnico, ProcesoAsignado::class);
    }

    public function test_quien_no_es_admin_no_puede_asignar(): void
    {
        $paso = $this->paso();
        $tecnico = $this->usuarioApi(['procesos.ver', 'procesos.trabajar']);

        $this->actingAs($tecnico)
            ->post(route('inventory.procesos.asignar', $paso), ['user_id' => $tecnico->id])
            ->assertForbidden();

        $this->assertNull($paso->refresh()->responsable_id);
    }

    public function test_ver_todos_deja_consultar_lo_de_otros_pero_no_trabajarlo(): void
    {
        $paso = $this->paso();
        $duenio = $this->usuarioApi(['procesos.ver', 'procesos.trabajar'], false, ['name' => 'TECNICO DUENIO']);
        $paso->update(['responsable_id' => $duenio->id, 'estado' => 'en_curso']);

        // Sin el permiso: ni lo ve ni lo abre.
        $this->actingAs($this->usuarioApi(['procesos.ver', 'procesos.trabajar']))
            ->get(route('inventory.procesos.index'))->assertOk()->assertDontSee('SN-AS1');
        $this->get(route('inventory.procesos.show', $paso))->assertForbidden();

        // Con «ver todos»: lo ve y lo abre, solo para consultar.
        $this->flushSession();
        $this->actingAs($this->usuarioApi(['procesos.ver', 'procesos.trabajar', 'procesos.descartar', 'procesos.ver_todos']))
            ->get(route('inventory.procesos.index'))->assertOk()->assertSee('SN-AS1')->assertSee('Ver proceso')->assertDontSee('data-asignar="', false);
        $this->get(route('inventory.procesos.show', $paso))->assertOk()->assertSee('Solo consulta')
            ->assertDontSee('data-guardar-avance', false)->assertDontSee('Descartar este proceso');
        $this->post(route('inventory.procesos.avance', $paso), ['nota' => 'x'])->assertForbidden();
        $this->post(route('inventory.procesos.omitir', $paso), ['motivo' => 'No hacía falta hacerlo'])->assertForbidden();

        // Su responsable sigue trabajando igual.
        $this->flushSession();
        $this->actingAs($duenio)->get(route('inventory.procesos.show', $paso))->assertOk()
            ->assertSee('data-guardar-avance', false)->assertDontSee('Solo consulta');
    }

    public function test_no_se_asigna_a_una_cuenta_baneada(): void
    {
        $paso = $this->paso();
        $baneado = $this->usuarioApi();
        $baneado->forceFill(['status' => User::STATUS_BANNED])->save();

        $this->actingAs($this->usuarioApi([], true))
            ->post(route('inventory.procesos.asignar', $paso), ['user_id' => $baneado->id])
            ->assertSessionHasErrors('user_id');

        $this->assertNull($paso->refresh()->responsable_id);
    }
}
