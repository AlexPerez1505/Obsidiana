<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\OrdenServicio;
use App\Models\PresupuestoServicio;
use App\Models\User;
use App\Notifications\OrdenServicioAsignada;
use App\Notifications\OrdenServicioAviso;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Services\ServicioTecnico\Presupuestos;
use App\Support\Destinatarios;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/** Cada aviso le llega a la persona que le toca, no a todos los que podrían hacerlo. */
class AvisosSoloAQuienLeTocaTest extends TestCase
{
    use DatabaseTransactions, UsaApi;

    public function test_los_avisos_de_una_orden_van_solo_a_quien_la_lleva_y_a_su_ingeniero(): void
    {
        Storage::fake('local');
        Notification::fake();
        $permisos = ['st.ver', 'st.ver_todas', 'st.recibir', 'st.asignar', 'st.presupuestar', 'st.registrar_decision'];
        $recepcion = $this->usuarioApi(['st.ver', 'st.recibir']);
        $lleva = $this->usuarioApi($permisos);
        $otroCoord = $this->usuarioApi($permisos);
        $ing = $this->usuarioApi(['st.ver', 'st.diagnosticar']);
        $otroIng = $this->usuarioApi(['st.ver', 'st.diagnosticar']);
        $admin = $this->usuarioApi([], true);
        $svc = app(OrdenesServicio::class);
        $cliente = Customer::create(['nombre' => 'HOSPITAL '.Str::random(5), 'activo' => true, 'etapa' => 'cliente']);

        // Aún no tiene dueño: a quienes asignan, no al administrador.
        $o = $svc->recibir(['customer_id' => $cliente->id, 'tipo' => 'Procesador', 'serie' => 'AV-'.Str::random(6), 'llegada' => 'instalaciones',
            'falla_reportada' => 'Sin imagen', 'condicion_fisica' => 'Bien'], [UploadedFile::fake()->image('a.jpg')], $recepcion);
        Notification::assertSentTo([$lleva, $otroCoord], OrdenServicioAviso::class);
        Notification::assertNothingSentTo($admin);
        Notification::assertNothingSentTo($ing);

        // La asignación, solo a su ingeniero.
        Notification::fake();
        $svc->asignar($o, $ing->id, null, $lleva);
        Notification::assertSentTo($ing, OrdenServicioAsignada::class);
        foreach ([$otroIng, $lleva, $otroCoord, $admin] as $u) {
            Notification::assertNothingSentTo($u);
        }

        // Diagnóstico publicado: solo a quien lleva la orden.
        Notification::fake();
        $svc->guardarDiagnostico($o->fresh(), ['falla_confirmada' => 'X', 'diagnostico_cliente' => 'X', 'trabajo_sugerido' => 'X',
            'pruebas' => [['prueba' => 'Video', 'resultado' => 'falla']]], $ing);
        $svc->publicarDiagnostico($o->fresh(), $ing);
        Notification::assertSentToTimes($lleva, OrdenServicioAviso::class, 1);
        foreach ([$otroCoord, $otroIng, $admin] as $u) {
            Notification::assertNothingSentTo($u);
        }

        // El cliente aprueba: quien lleva la orden y su ingeniero, una vez cada uno.
        $p = app(Presupuestos::class)->nuevo($o->fresh(), 'base', $lleva);
        $p->conceptos()->update(['precio_unitario' => 100, 'importe' => 100]);
        $p->recalcular();
        app(Presupuestos::class)->enviar($p->fresh(), $lleva);
        Notification::fake();
        app(Presupuestos::class)->decidir($p->fresh(), PresupuestoServicio::APROBADO, ['nombre' => 'Dra. Ruiz'], null);
        $this->assertSame(OrdenServicio::APROBADA, $o->fresh()->estado);
        Notification::assertSentToTimes($lleva, OrdenServicioAviso::class, 1);
        Notification::assertSentToTimes($ing, OrdenServicioAviso::class, 1);
        foreach ([$otroCoord, $otroIng, $admin] as $u) {
            Notification::assertNothingSentTo($u);
        }

        // Si quien la llevaba ya no está, le llega al grupo: no se pierde.
        $lleva->forceFill(['status' => User::STATUS_BANNED])->save();
        Notification::fake();
        $svc->cancelar($o->fresh(), 'Ya no quiso', $recepcion);
        Notification::assertSentToTimes($otroCoord, OrdenServicioAviso::class, 1);
        Notification::assertNothingSentTo($lleva);
        Notification::assertNothingSentTo($admin);
    }

    public function test_un_permiso_que_nadie_tiene_avisa_a_los_administradores(): void
    {
        \App\Models\Permission::where('name', 'garantias.aprobar')->delete();
        $admin = $this->usuarioApi([], true);
        $otro = $this->usuarioApi(['garantias.ver']);

        $ids = Destinatarios::conPermiso('garantias.aprobar')->pluck('id');
        $this->assertTrue($ids->contains($admin->id));
        $this->assertFalse($ids->contains($otro->id));
    }
}
