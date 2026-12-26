<?php

namespace Tests\Feature;

use App\Models\ClienteContacto;
use App\Models\Customer;
use App\Models\EquipoCliente;
use App\Models\Garantia;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Notifications\OrdenServicioAsignada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

class ServicioTecnicoEtapa1Test extends TestCase
{
    use DatabaseTransactions, UsaApi;

    private User $recepcion;
    private User $coordinador;
    private User $ingeniero;
    private User $otroIngeniero;
    private Customer $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->recepcion = $this->usuario(['st.ver', 'st.recibir']);
        $this->coordinador = $this->usuario(['st.ver', 'st.ver_todas', 'st.asignar', 'st.cancelar', 'st.recibir']);
        $this->ingeniero = $this->usuario(['st.ver', 'st.diagnosticar'], 'ING LUIS '.Str::random(4));
        $this->otroIngeniero = $this->usuario(['st.ver', 'st.diagnosticar'], 'ING ANA '.Str::random(4));
        $this->cliente = Customer::create(['nombre' => 'HOSPITAL PRUEBA '.Str::random(5), 'telefono' => (string) random_int(5500000000, 5599999999),
            'gmail' => 'hospital@ejemplo.com', 'activo' => true, 'etapa' => 'cliente']);
    }

    private function usuario(array $permisos, ?string $nombre = null): User
    {
        $u = $this->usuarioApi($permisos, atributos: $nombre ? ['name' => $nombre] : []);
        $u->setAttribute('ficha_completada', true);

        return $u;
    }

    private function datos(array $extra = []): array
    {
        return array_merge([
            'customer_id' => $this->cliente->id,
            'contacto_nombre' => 'Dra. Patricia Ruiz',
            'contacto_correo' => 'patricia@ejemplo.com',
            'contacto_telefono' => '5512345678',
            'tipo' => 'Procesador de video',
            'marca' => 'Olympus',
            'modelo' => 'CV-190',
            'serie' => 'cv190-'.Str::random(6),
            'llegada' => 'paqueteria',
            'paqueteria_entrada' => 'DHL',
            'guia_entrada' => 'dhl-555',
            'falla_reportada' => 'No da imagen en el monitor.',
            'condicion_fisica' => 'Rayón en la tapa superior.',
            'accesorios' => ['cable_corriente', 'teclado'],
            'fotos' => [UploadedFile::fake()->image('frente.jpg', 800, 600)],
        ], $extra);
    }

    private function recibir(array $extra = []): OrdenServicio
    {
        $this->actingAs($this->recepcion)->post(route('st.store'), $this->datos($extra))->assertRedirect();

        return OrdenServicio::query()->latest('id')->firstOrFail();
    }

    private function asignada(): OrdenServicio
    {
        $o = $this->recibir();
        $this->actingAs($this->coordinador)->post(route('st.asignar', $o), ['ingeniero_id' => $this->ingeniero->id])->assertRedirect();

        return $o->fresh();
    }

    public function test_la_recepcion_abre_la_orden_con_folio_expediente_contacto_fotos_y_bitacora(): void
    {
        $o = $this->recibir();

        $this->assertMatchesRegularExpression('/^ST-\d{4}-\d{4}$/', $o->folio);
        $this->assertTrue(Str::isUuid($o->public_token));
        $this->assertSame(OrdenServicio::RECIBIDA, $o->estado);
        $this->assertSame('DHL-555', $o->guia_entrada);
        $this->assertSame(['cable_corriente', 'teclado'], $o->accesorios['marcados']);
        $this->assertSame('Olympus CV-190', $o->equipo->nombre());
        $this->assertSame($this->cliente->id, $o->equipo->customer_id);
        $this->assertSame('Dra. Patricia Ruiz', $o->contacto->nombre);
        $this->assertCount(1, $o->evidencias);
        $this->assertTrue($o->evidencias->first()->publica);
        Storage::disk('local')->assertExists($o->evidencias->first()->path);
        $this->assertTrue($o->eventos()->where('tipo', 'recepcion')->where('publico', true)->exists());

        $this->get(route('st.comprobante', $o))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_la_misma_serie_reutiliza_el_expediente_y_no_deja_abrir_dos_ordenes(): void
    {
        $serie = 'SER-'.Str::random(6);
        $primera = $this->recibir(['serie' => $serie]);

        $this->actingAs($this->recepcion)->post(route('st.store'), $this->datos(['serie' => $serie]))
            ->assertSessionHasErrors(['serie' => "Este equipo ya tiene abierta la orden {$primera->folio}."]);

        // Cancelada pero sin devolver: el equipo sigue aquí, no se abre otra.
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $primera), ['motivo' => 'Prueba de reingreso']);
        $this->actingAs($this->recepcion)->post(route('st.store'), $this->datos(['serie' => $serie]))->assertSessionHasErrors('serie');

        // Ya devuelta, la misma serie vuelve a entrar sobre el mismo expediente.
        $primera->fresh()->update(['estado' => OrdenServicio::ENTREGADA, 'estado_entrega' => 'entregado']);
        $segunda = $this->recibir(['serie' => strtolower($serie)]);

        $this->assertSame($primera->equipo_cliente_id, $segunda->equipo_cliente_id);
        $this->assertSame(1, EquipoCliente::where('customer_id', $this->cliente->id)->where('serie', $serie)->count());
        $this->assertNotSame($primera->folio, $segunda->folio);
    }

    public function test_si_medibuy_vendio_el_equipo_se_liga_su_garantia(): void
    {
        $serie = 'GAR-'.Str::random(6);
        $g = Garantia::create(['customer_id' => $this->cliente->id, 'descripcion' => 'Procesador', 'no_serie' => $serie,
            'meses' => 12, 'inicio' => now()->subMonths(3), 'vence' => now()->addMonths(9), 'estado' => 'activa', 'origen' => 'manual', 'tipo' => 'fabricante']);

        $o = $this->recibir(['serie' => $serie]);

        $this->assertSame($g->id, $o->equipo->garantia_id);
        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertSee('Garantía MediBuy vigente');
    }

    public function test_recepcion_exige_fotos_falla_condicion_y_guia_si_llego_por_paqueteria(): void
    {
        $this->actingAs($this->recepcion)->post(route('st.store'), $this->datos(['fotos' => [], 'falla_reportada' => '', 'condicion_fisica' => '', 'guia_entrada' => '']))
            ->assertSessionHasErrors(['fotos', 'falla_reportada', 'condicion_fisica', 'guia_entrada']);
        $this->actingAs($this->recepcion)->post(route('st.store'), $this->datos(['serie' => '']))
            ->assertSessionHasErrors('serie');
        $this->assertSame(0, OrdenServicio::where('customer_id', $this->cliente->id)->count());
    }

    public function test_asignar_avisa_al_ingeniero_y_reasignar_deja_historial(): void
    {
        Notification::fake();
        $o = $this->recibir();

        $this->actingAs($this->coordinador)->post(route('st.asignar', $o), ['ingeniero_id' => $this->ingeniero->id, 'nota' => 'Urgente'])->assertRedirect();
        $o->refresh();
        $this->assertSame(OrdenServicio::ASIGNADA, $o->estado);
        Notification::assertSentTo($this->ingeniero, OrdenServicioAsignada::class, fn ($n) => $n->orden->id === $o->id
            && $n->toDatabase($this->ingeniero)['url'] === route('st.show', $o));

        $this->actingAs($this->coordinador)->post(route('st.asignar', $o), ['ingeniero_id' => $this->otroIngeniero->id])->assertRedirect();
        Notification::assertSentTo($this->otroIngeniero, OrdenServicioAsignada::class);
        $this->assertSame($this->otroIngeniero->id, $o->fresh()->ingeniero_id);
        $this->assertSame(2, $o->asignaciones()->count());
        $this->assertSame($this->ingeniero->id, $o->asignaciones()->first()->anterior_id);
        $this->assertTrue($o->eventos()->where('tipo', 'reasignacion')->exists());

        // A alguien sin permiso de diagnosticar no se le asigna.
        $this->actingAs($this->coordinador)->post(route('st.asignar', $o), ['ingeniero_id' => $this->recepcion->id])->assertSessionHasErrors('ingeniero_id');
        // Recepción no puede asignar.
        $this->actingAs($this->recepcion)->post(route('st.asignar', $o), ['ingeniero_id' => $this->ingeniero->id])->assertForbidden();
    }

    public function test_mis_ordenes_y_la_bandeja_solo_muestran_lo_que_le_toca_a_cada_quien(): void
    {
        $o = $this->asignada();

        $this->actingAs($this->ingeniero)->get(route('st.mis'))->assertOk()->assertSee($o->folio);
        $this->actingAs($this->otroIngeniero)->get(route('st.mis'))->assertDontSee($o->folio);
        $this->actingAs($this->otroIngeniero)->get(route('st.index'))->assertDontSee($o->folio);
        $this->actingAs($this->otroIngeniero)->get(route('st.show', $o))->assertForbidden();
        $this->actingAs($this->coordinador)->get(route('st.index', ['q' => 'CV-190']))->assertSee($o->folio);
        $this->actingAs($this->coordinador)->get(route('st.index', ['q' => 'DHL-555']))->assertSee($o->folio);
    }

    public function test_solo_el_ingeniero_asignado_diagnostica_y_publicar_exige_lo_minimo(): void
    {
        $o = $this->asignada();

        $this->actingAs($this->otroIngeniero)->post(route('st.diagnostico.iniciar', $o))->assertForbidden();

        $this->actingAs($this->ingeniero)->post(route('st.diagnostico.iniciar', $o))->assertRedirect();
        $this->assertSame(OrdenServicio::EN_DIAGNOSTICO, $o->fresh()->estado);

        $this->actingAs($this->ingeniero)->post(route('st.diagnostico.publicar', $o))
            ->assertSessionHasErrors(['orden' => 'Antes de publicar falta: la falla confirmada, el diagnóstico para el cliente, el trabajo que se propone, al menos una prueba realizada.']);

        $this->actingAs($this->ingeniero)->put(route('st.diagnostico.guardar', $o), [
            'falla_confirmada' => 'Tarjeta de video U14 dañada.',
            'diagnostico_cliente' => 'La tarjeta que genera la imagen está dañada.',
            'trabajo_sugerido' => 'Cambiar la tarjeta de video y calibrar.',
            'notas_internas' => 'Costo proveedor $9,000. NO COMPARTIR.',
            'pruebas' => [['prueba' => 'Salida de video', 'resultado' => 'falla', 'observacion' => 'Sin señal'], ['prueba' => '', 'resultado' => 'ok']],
            'refacciones' => [['nombre' => 'Tarjeta de video CV-190', 'cantidad' => 1]],
            'publicar' => 1,
        ])->assertRedirect();

        $o->refresh();
        $this->assertSame(OrdenServicio::DIAGNOSTICO_PUBLICADO, $o->estado);
        $this->assertNotNull($o->diagnostico_publicado_en);
        $this->assertSame(1, $o->pruebas()->count());
        $this->assertSame('Tarjeta de video CV-190', $o->refacciones_necesarias[0]['nombre']);

        // Publicado ya no se edita.
        $this->actingAs($this->ingeniero)->put(route('st.diagnostico.guardar', $o), ['falla_confirmada' => 'Otra'])->assertSessionHasErrors('orden');
    }

    public function test_el_cliente_ve_solo_lo_publico_de_su_orden(): void
    {
        $o = $this->asignada();
        $this->actingAs($this->ingeniero)->put(route('st.diagnostico.guardar', $o), [
            'falla_confirmada' => 'Corto en U14 por humedad.',
            'diagnostico_cliente' => 'La tarjeta que genera la imagen está dañada.',
            'trabajo_sugerido' => 'Cambiar la tarjeta de video.',
            'notas_internas' => 'Costo proveedor $9,000.',
            'pruebas' => [['prueba' => 'Salida de video', 'resultado' => 'falla']],
            'publicar' => 1,
        ]);
        $this->actingAs($this->ingeniero)->post(route('st.evidencias.store', $o), [
            'etapa' => 'diagnostico', 'archivos' => [UploadedFile::fake()->image('interna.jpg')],
        ]);
        $privada = $o->evidencias()->where('etapa', 'diagnostico')->firstOrFail();
        $this->assertFalse($privada->publica);

        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->get(route('publico.servicio', $o->public_token))->assertOk()
            ->assertSee($o->folio)->assertSee('Diagnóstico listo')
            ->assertSee('La tarjeta que genera la imagen está dañada.')->assertSee('Recibimos tu equipo por paquetería')
            ->assertDontSee('Corto en U14')->assertDontSee('Costo proveedor')->assertDontSee($this->ingeniero->name);

        $this->get(route('publico.servicio.evidencia', [$o->public_token, $privada->id]))->assertNotFound();
        $publica = $o->evidencias()->where('publica', true)->firstOrFail();
        $this->get(route('publico.servicio.evidencia', [$o->public_token, $publica->id]))->assertOk();
        $this->get(route('publico.servicio.comprobante', $o->public_token))->assertOk();
    }

    public function test_un_cliente_no_puede_ver_el_folio_de_otro(): void
    {
        $mia = $this->recibir();
        $otroCliente = Customer::create(['nombre' => 'OTRA CLINICA '.Str::random(4), 'activo' => true, 'etapa' => 'cliente']);
        $ajena = $this->recibir(['customer_id' => $otroCliente->id]);
        $fotoAjena = $ajena->evidencias()->firstOrFail();

        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->get(route('publico.servicio', (string) Str::uuid()))->assertNotFound();
        $this->get(route('publico.servicio', $mia->public_token))->assertDontSee($ajena->folio);
        // Con mi token no se abre una foto de otra orden.
        $this->get(route('publico.servicio.evidencia', [$mia->public_token, $fotoAjena->id]))->assertNotFound();
    }

    public function test_otro_equipo_del_mismo_envio_queda_ligado_por_la_guia(): void
    {
        $a = $this->recibir();
        $this->actingAs($this->recepcion)->get(route('st.create', ['desde' => $a->id]))->assertOk()->assertSee('DHL-555');
        $b = $this->recibir(['contacto_id' => $a->contacto_id, 'contacto_nombre' => null, 'modelo' => 'CLV-190']);

        $this->assertSame($a->contacto_id, $b->contacto_id);
        $this->assertSame([$b->folio], $a->delMismoEnvio()->pluck('folio')->all());
        $this->assertSame(1, ClienteContacto::where('customer_id', $this->cliente->id)->count());
    }

    public function test_cancelar_exige_motivo_y_lo_ve_el_cliente(): void
    {
        $o = $this->recibir();
        $this->actingAs($this->ingeniero)->post(route('st.cancelar', $o), ['motivo' => 'Sin permiso'])->assertForbidden();
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $o), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $o), ['motivo' => 'El cliente lo recogió sin revisión'])->assertRedirect();

        $o->refresh();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);
        $this->assertTrue($o->sin_reparar);
        $this->assertSame('Cancelada · por devolver', $o->estadoLabel());
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $o), ['motivo' => 'Otra vez cancelar'])->assertSessionHasErrors('orden');
        $this->post(route('st.asignar', $o), ['ingeniero_id' => $this->ingeniero->id])->assertSessionHasErrors('orden');
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->get(route('publico.servicio', $o->public_token))->assertSee('El cliente lo recogió sin revisión');
    }

    public function test_el_rol_mantenimiento_entra_a_sus_ordenes(): void
    {
        $o = $this->asignada();
        $rol = \App\Models\Role::firstOrCreate(['name' => 'mantenimiento'], ['label' => 'Mantenimiento']);
        $this->ingeniero->roles()->syncWithoutDetaching([$rol->id]);

        $this->actingAs($this->ingeniero->fresh())->get(route('st.show', $o))->assertOk()->assertSee('Iniciar diagnóstico');
    }
}
