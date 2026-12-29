<?php

namespace Tests\Feature;

use App\Models\CriterioValidacion;
use App\Models\Customer;
use App\Models\OrdenServicio;
use App\Models\PresupuestoServicio;
use App\Models\User;
use App\Services\ServicioTecnico\OrdenesServicio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

class ServicioTecnicoEtapa2Test extends TestCase
{
    use DatabaseTransactions, UsaApi;

    private User $coordinador;
    private User $ingeniero;
    private User $validador;
    private Customer $cliente;

    /** Una firma dibujada de verdad (PNG en data URI), como la manda el lienzo. */
    private function firma(): string
    {
        $im = imagecreatetruecolor(300, 120);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imageline($im, 20, 90, 280, 30, imagecolorallocate($im, 10, 10, 10));
        ob_start();
        imagepng($im);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->coordinador = $this->usuario(['st.ver', 'st.ver_todas', 'st.asignar', 'st.recibir', 'st.presupuestar', 'st.registrar_decision', 'st.cancelar']);
        $this->ingeniero = $this->usuario(['st.ver', 'st.diagnosticar'], 'ING LUIS '.Str::random(4));
        $this->validador = $this->usuario(['st.ver', 'st.validar'], 'VAL ANA '.Str::random(4));
        $this->cliente = Customer::create(['nombre' => 'HOSPITAL E2 '.Str::random(5), 'activo' => true, 'etapa' => 'cliente']);
    }

    private function usuario(array $permisos, ?string $nombre = null): User
    {
        $u = $this->usuarioApi($permisos, atributos: $nombre ? ['name' => $nombre] : []);
        $u->setAttribute('ficha_completada', true);

        return $u;
    }

    /** Orden con diagnóstico publicado, lista para presupuestar. */
    private function ordenPublicada(): OrdenServicio
    {
        $svc = app(OrdenesServicio::class);
        $o = $svc->recibir([
            'customer_id' => $this->cliente->id, 'contacto_nombre' => 'Dra. Ruiz', 'tipo' => 'Procesador de video',
            'marca' => 'Olympus', 'modelo' => 'CV-190', 'serie' => 'E2-'.Str::random(6), 'llegada' => 'paqueteria',
            'guia_entrada' => 'G-1', 'falla_reportada' => 'Sin imagen', 'condicion_fisica' => 'Rayón en tapa',
            'acepta_cargo_diagnostico' => true, 'cargo_diagnostico' => 1500,
        ], [UploadedFile::fake()->image('a.jpg')], $this->coordinador);
        $svc->asignar($o, $this->ingeniero->id, null, $this->coordinador);
        $svc->guardarDiagnostico($o->fresh(), [
            'falla_confirmada' => 'Tarjeta U14', 'diagnostico_cliente' => 'Tarjeta de imagen dañada.', 'trabajo_sugerido' => 'Cambiar tarjeta.',
            'pruebas' => [['prueba' => 'Video', 'resultado' => 'falla']], 'refacciones' => [['nombre' => 'Tarjeta de video', 'cantidad' => 1]],
        ], $this->ingeniero);
        $svc->publicarDiagnostico($o->fresh(), $this->ingeniero);

        return $o->fresh();
    }

    /** Crea, llena y envía el presupuesto base. */
    private function enviarPresupuesto(OrdenServicio $o, array $extra = []): PresupuestoServicio
    {
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.store', $o), ['tipo' => $extra['tipo'] ?? 'base'])->assertRedirect();
        $p = $o->presupuestos()->reorder('id', 'desc')->firstOrFail();
        $this->put(route('st.presupuestos.update', [$o, $p]), array_merge([
            'conceptos' => [
                ['categoria' => 'refaccion', 'descripcion' => 'Tarjeta de video', 'cantidad' => 1, 'precio_unitario' => 12000, 'costo_unitario' => 9000],
                ['categoria' => 'mano_obra', 'descripcion' => 'Mano de obra', 'cantidad' => 1, 'precio_unitario' => 3000],
            ],
            'aplica_iva' => 1, 'vigencia_hasta' => today()->addDays(10)->toDateString(), 'plazo_dias' => 5,
            'condiciones' => 'Pago contra entrega.', 'enviar' => 1,
        ], $extra))->assertRedirect();

        return $p->fresh();
    }

    private function portal(OrdenServicio $o)
    {
        // El cliente no comparte sesión con el personal: sin avisos ni login de otra pestaña.
        Auth::forgetGuards();
        $this->flushSession();

        return $this->get(route('publico.servicio', $o->public_token));
    }

    private function aprobarEnPortal(OrdenServicio $o, PresupuestoServicio $p)
    {
        Auth::forgetGuards();

        return $this->post(route('publico.servicio.decidir', [$o->public_token, $p->id]), ['decision' => 'aprobado', 'nombre' => 'Dra. Ruiz', 'acepto' => 1]);
    }

    /** Lleva la orden aprobada hasta en_validacion. */
    private function repararYMandarAValidar(OrdenServicio $o): OrdenServicio
    {
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o))->assertRedirect();
        $this->post(route('st.trabajos.store', $o), ['tipo' => 'trabajo', 'descripcion' => 'Se cambió la tarjeta de video'])->assertRedirect();
        $this->post(route('st.trabajos.store', $o), ['tipo' => 'refaccion', 'descripcion' => 'Tarjeta de video', 'cantidad' => 1])->assertRedirect();
        $this->post(route('st.evidencias.store', $o), ['etapa' => 'reparacion', 'momento' => 'despues', 'publica' => 1,
            'archivos' => [UploadedFile::fake()->image('despues.jpg')]])->assertRedirect();
        $this->post(route('st.validacion.solicitar', $o))->assertRedirect()->assertSessionHasNoErrors();

        return $o->fresh();
    }

    public function test_presupuesto_toma_el_diagnostico_se_envia_y_el_cliente_no_ve_costos(): void
    {
        $o = $this->ordenPublicada();
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.store', $o), ['tipo' => 'base']);
        $borrador = $o->presupuestos()->firstOrFail();
        $this->assertSame($o->folio.'-P1', $borrador->folio);
        $this->assertSame(['Tarjeta de video'], $borrador->conceptos->where('categoria', 'refaccion')->pluck('descripcion')->all());

        // Un borrador no lo ve el cliente.
        $this->portal($o)->assertDontSee($borrador->folio);

        $p = $this->enviarPresupuesto($o);
        $this->assertSame(PresupuestoServicio::ENVIADO, $p->estado);
        $this->assertEqualsWithDelta(17400.0, (float) $p->total, 0.001);
        $this->assertSame(OrdenServicio::ESPERANDO_DECISION, $o->fresh()->estado);

        $this->portal($o)->assertOk()->assertSee('Presupuesto por decidir')->assertSee('$17,400.00')->assertSee('Aprobar')
            ->assertDontSee('9,000')->assertDontSee('Costo');
        $this->get(route('publico.servicio.presupuesto', [$o->public_token, $p->id]))->assertOk();

        // Ya enviado no se edita.
        $this->actingAs($this->coordinador)->put(route('st.presupuestos.update', [$o, $p]), ['conceptos' => [['descripcion' => 'x', 'precio_unitario' => 1]], 'vigencia_hasta' => today()->toDateString()])
            ->assertSessionHasErrors('orden');
    }

    public function test_el_cliente_aprueba_desde_el_celular_y_no_se_registra_dos_veces(): void
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);

        $this->aprobarEnPortal($o, $p)->assertRedirect(route('publico.servicio', $o->public_token));
        $p->refresh();
        $this->assertSame(PresupuestoServicio::APROBADO, $p->estado);
        $this->assertSame(OrdenServicio::APROBADA, $o->fresh()->estado);
        $d = $p->decisiones()->firstOrFail();
        $this->assertSame('portal', $d->canal);
        $this->assertSame('Dra. Ruiz', $d->nombre);
        $this->assertNull($d->capturado_por);
        $this->assertNotNull($d->ip);

        // Segundo clic: no cuenta.
        $this->aprobarEnPortal($o, $p)->assertSessionHasErrors('presupuesto');
        $this->assertSame(1, $p->decisiones()->count());

        // Aprobar exige aceptar condiciones.
        $o2 = $this->ordenPublicada();
        $p2 = $this->enviarPresupuesto($o2);
        Auth::forgetGuards();
        $this->post(route('publico.servicio.decidir', [$o2->public_token, $p2->id]), ['decision' => 'aprobado', 'nombre' => 'X'])->assertSessionHasErrors('acepto');
    }

    public function test_presupuesto_rechazado_exige_motivo_y_se_devuelve_sin_reparar(): void
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);
        Auth::forgetGuards();

        $this->post(route('publico.servicio.decidir', [$o->public_token, $p->id]), ['decision' => 'rechazado', 'nombre' => 'Dra. Ruiz'])->assertSessionHasErrors('motivo');
        $this->post(route('publico.servicio.decidir', [$o->public_token, $p->id]), ['decision' => 'rechazado', 'nombre' => 'Dra. Ruiz', 'motivo' => 'Muy caro'])->assertRedirect();
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o))->assertSessionHasErrors('orden');
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.store', $o), ['tipo' => 'base'])->assertSessionHasErrors('orden');
        $this->get(route('st.show', $o))->assertOk()->assertSee('solo falta devolver el equipo')->assertDontSee('Nueva versión');
        $o->refresh();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);
        $this->assertTrue($o->sin_reparar);
        $this->assertSame('Muy caro', $o->motivo_sin_reparar);
        $this->assertFalse($o->sin_cargos, 'El cargo de diagnóstico aceptado no se perdona solo');

        $this->portal($o)->assertSee('Devolución sin reparar')->assertSee('Muy caro')->assertDontSee('Reporte de servicio');
        $this->get(route('publico.servicio.reporte', $o->public_token))->assertNotFound();
    }

    public function test_cancelar_con_presupuesto_enviado_termina_el_proceso_y_ya_no_se_puede_aprobar(): void
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $o), ['motivo' => 'El cliente ya no quiso'])->assertSessionHasNoErrors();

        $this->assertSame(PresupuestoServicio::CANCELADO, $p->fresh()->estado);
        $this->portal($o)->assertOk()->assertSee('El cliente ya no quiso')->assertSee('Por devolver')->assertDontSee('Confirmar aprobación');
        $this->aprobarEnPortal($o, $p)->assertSessionHasErrors('presupuesto');
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->fresh()->estado);

        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()->assertSee('solo falta devolver el equipo')
            ->assertDontSee('Registrar decisión')->assertDontSee('dlgSinReparar');
        $this->get(route('st.index', ['estado' => 'sin_reparar']))->assertOk()->assertSee($o->folio);
    }

    private function enReparacion(): array
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);
        $this->aprobarEnPortal($o, $p);
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o))->assertSessionHasNoErrors();
        $ref = \App\Models\Refaccion::create(['name' => 'FUSIBLE '.Str::random(5), 'subtype' => 'GENERAL', 'stock' => 5, 'price' => 10]);
        $this->post(route('st.trabajos.store', $o), ['tipo' => 'refaccion', 'origen' => 'inventario', 'refaccion_id' => $ref->id, 'cantidad' => 2])->assertSessionHasNoErrors();
        $this->post(route('st.trabajos.store', $o), ['tipo' => 'refaccion', 'origen' => 'comprar', 'descripcion' => 'TARJETA '.$o->folio, 'cantidad' => 1])->assertSessionHasNoErrors();
        $this->assertSame(3, (int) $ref->fresh()->stock);

        return [$o->fresh(), $p->fresh(), $ref];
    }

    public function test_cancelar_en_reparacion_regresa_refacciones_y_quita_lo_por_comprar(): void
    {
        [$o, , $ref] = $this->enReparacion();
        $comprar = fn () => app(\App\Services\Almacen\TomaDeRefacciones::class)->porComprar()->pluck('descripcion');
        $this->assertTrue($comprar()->contains('TARJETA '.$o->folio));

        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()->assertSee('Regresar al inventario')->assertSee('Editar presupuesto')->assertSee('Ya no quiere la reparación');
        $this->post(route('st.cancelar', $o), ['motivo' => 'Se arrepintió', 'regresar_refacciones' => 1])->assertSessionHasNoErrors();
        $this->assertSame(5, (int) $ref->fresh()->stock);
        $this->assertFalse($comprar()->contains('TARJETA '.$o->folio));
        $this->assertSame('Cancelada · por devolver', $o->fresh()->estadoLabel());

        // Sin confirmar, lo instalado no se regresa.
        [$o2, , $ref2] = $this->enReparacion();
        $this->actingAs($this->coordinador)->post(route('st.cancelar', $o2), ['motivo' => 'Se arrepintió'])->assertSessionHasNoErrors();
        $this->assertSame(3, (int) $ref2->fresh()->stock);
    }

    public function test_el_cliente_aprobo_y_luego_ya_no_quiso(): void
    {
        [$o, $p, $ref] = $this->enReparacion();
        $datos = ['accion' => 'cancelar', 'nombre' => 'Dra. Ruiz', 'canal' => 'telefono', 'motivo' => 'Compró otro equipo', 'regresar_refacciones' => 1];
        $this->actingAs($this->ingeniero)->post(route('st.presupuestos.cambiar_decision', [$o, $p]), $datos)->assertForbidden();
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.cambiar_decision', [$o, $p]), $datos)->assertSessionHasNoErrors();

        $o->refresh();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);
        $this->assertSame('No aprobada · por devolver', $o->estadoLabel());
        $this->assertSame(PresupuestoServicio::RECHAZADO, $p->fresh()->estado);
        $this->assertSame(['rechazado', 'aprobado'], $p->decisiones()->pluck('decision')->all(), 'La aprobación original no se borra');
        $this->assertSame(5, (int) $ref->fresh()->stock);
        $this->post(route('st.presupuestos.cambiar_decision', [$o, $p]), $datos)->assertSessionHasErrors('orden');
        $this->get(route('st.show', $o))->assertOk()->assertSee('Antes: aprobado')->assertDontSee('Editar presupuesto')->assertDontSee('Ya no quiere la reparación');
        $this->portal($o)->assertOk()->assertSee('Compró otro equipo');
    }

    public function test_el_cliente_aprobo_y_luego_pidio_cambios(): void
    {
        [$o, $p, $ref] = $this->enReparacion();
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.cambiar_decision', [$o, $p]),
            ['accion' => 'editar', 'nombre' => 'Dra. Ruiz', 'canal' => 'presencial', 'motivo' => 'Quiere otra refacción'])->assertSessionHasNoErrors();

        $this->assertSame(PresupuestoServicio::SUSTITUIDO, $p->fresh()->estado);
        $this->assertSame(OrdenServicio::DIAGNOSTICO_PUBLICADO, $o->fresh()->estado);
        $this->assertSame(0.0, $o->fresh()->totalAutorizado());
        $this->assertSame(3, (int) $ref->fresh()->stock, 'Editar no mueve refacciones');
        $this->get(route('st.show', $o))->assertOk()->assertSee('Cambios pedidos');

        $p2 = $this->enviarPresupuesto($o, ['conceptos' => [['categoria' => 'mano_obra', 'descripcion' => 'Mano de obra', 'cantidad' => 1, 'precio_unitario' => 5000]]]);
        $this->assertSame($o->folio.'-P2', $p2->folio);
        $this->portal($o)->assertOk()->assertSee('$5,800.00');
        $this->aprobarEnPortal($o, $p2)->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(5800.0, $o->fresh()->totalAutorizado(), 0.001);
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o))->assertSessionHasNoErrors();
        $this->assertSame(OrdenServicio::EN_REPARACION, $o->fresh()->estado);
    }

    public function test_presupuesto_vencido_no_se_responde_y_la_version_nueva_lo_sustituye(): void
    {
        $o = $this->ordenPublicada();
        $p1 = $this->enviarPresupuesto($o);
        $p1->update(['vigencia_hasta' => today()->subDay()]);

        $this->portal($o)->assertSee('venció')->assertDontSee('Confirmar aprobación');
        $this->assertSame(PresupuestoServicio::VENCIDO, $p1->fresh()->estado);
        $this->aprobarEnPortal($o, $p1)->assertSessionHasErrors('presupuesto');

        $p2 = $this->enviarPresupuesto($o);
        $this->assertSame($o->folio.'-P2', $p2->folio);
        $this->assertSame($p1->id, $p2->sustituye_a_id);
        $this->assertSame(PresupuestoServicio::SUSTITUIDO, $p1->fresh()->estado);
        $this->assertSame(2, $p2->conceptos()->count(), 'La versión nueva copia los conceptos');

        // La versión vieja ya no se puede aprobar; la nueva sí.
        $this->aprobarEnPortal($o, $p1)->assertSessionHasErrors('presupuesto');
        $this->aprobarEnPortal($o, $p2)->assertSessionHasNoErrors();
        $this->assertSame(OrdenServicio::APROBADA, $o->fresh()->estado);
    }

    public function test_trabajo_adicional_no_toca_lo_aprobado_y_pide_autorizacion(): void
    {
        $o = $this->ordenPublicada();
        $base = $this->enviarPresupuesto($o);
        $this->aprobarEnPortal($o, $base);
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o))->assertRedirect();

        $amp = $this->enviarPresupuesto($o, ['tipo' => 'ampliacion', 'nota_cliente' => 'La fuente también está dañada.',
            'conceptos' => [['categoria' => 'refaccion', 'descripcion' => 'Fuente de poder', 'cantidad' => 1, 'precio_unitario' => 4000]]]);
        $this->assertSame($o->folio.'-A1', $amp->folio);
        $this->assertSame(OrdenServicio::AMPLIACION_PENDIENTE, $o->fresh()->estado);
        $this->assertSame(PresupuestoServicio::APROBADO, $base->fresh()->estado, 'El base sigue aprobado');

        // No se puede mandar a validación con el adicional sin decidir.
        $this->actingAs($this->ingeniero)->post(route('st.validacion.solicitar', $o))->assertSessionHasErrors('orden');

        $this->portal($o)->assertSee('Trabajo adicional por autorizar')->assertSee('La fuente también está dañada.');
        $this->aprobarEnPortal($o, $amp)->assertSessionHasNoErrors();
        $o->refresh();
        $this->assertSame(OrdenServicio::EN_REPARACION, $o->estado);
        $this->assertEqualsWithDelta(17400 + 4640, $o->totalAutorizado(), 0.001);
    }

    public function test_reparacion_que_falla_validacion_regresa_al_ingeniero_y_luego_pasa(): void
    {
        CriterioValidacion::create(['criterio' => 'Imagen estable 30 min', 'activo' => true]);
        $o = $this->ordenPublicada();
        $this->aprobarEnPortal($o, $this->enviarPresupuesto($o));

        // Sin trabajo ni evidencia no pasa a validación.
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o));
        $this->post(route('st.validacion.solicitar', $o))->assertSessionHasErrors('orden');
        $this->actingAs($this->coordinador)->post(route('st.reparacion.iniciar', $o))->assertForbidden();
        $o->update(['estado' => OrdenServicio::APROBADA]);
        $o = $this->repararYMandarAValidar($o->fresh());
        $this->assertSame(OrdenServicio::EN_VALIDACION, $o->estado);

        // Quien reparó no valida (aunque tuviera el permiso).
        $this->ingeniero->permissions()->syncWithoutDetaching([\App\Models\Permission::firstOrCreate(['name' => 'st.validar'], ['label' => 'v'])->id]);
        $this->ingeniero->olvidarPermisos();
        $this->actingAs($this->ingeniero)->post(route('st.validacion.store', $o), ['pruebas' => [['prueba' => 'X', 'resultado' => 'ok']], 'firma' => $this->firma()])
            ->assertSessionHasErrors('orden');

        // Falla: regresa con observaciones.
        $this->flushSession(); // otra persona, otra sesión
        $this->actingAs($this->validador)->get(route('st.show', $o))->assertOk()->assertSee('Imagen estable 30 min');
        $this->post(route('st.validacion.store', $o), ['pruebas' => [['prueba' => 'Imagen estable 30 min', 'resultado' => 'falla', 'observacion' => 'Parpadea a los 10 min']],
            'firma' => $this->firma()])->assertRedirect();
        $o->refresh();
        $this->assertSame(OrdenServicio::EN_REPARACION, $o->estado);
        $this->assertTrue($o->regresadaDeValidacion());
        $this->actingAs($this->ingeniero)->get(route('st.mis'))->assertSee('Regresadas de validación')->assertSee($o->folio);

        // Corrige y pasa.
        $this->post(route('st.trabajos.store', $o), ['tipo' => 'trabajo', 'descripcion' => 'Se resoldó el conector'])->assertRedirect();
        $this->post(route('st.validacion.solicitar', $o))->assertSessionHasNoErrors();
        $this->actingAs($this->validador)->post(route('st.validacion.store', $o), ['pruebas' => [['prueba' => 'Imagen estable 30 min', 'resultado' => 'ok']],
            'garantia_dias' => 90])->assertSessionHasErrors('firma');
        $this->post(route('st.validacion.store', $o), ['pruebas' => [['prueba' => 'Imagen estable 30 min', 'resultado' => 'ok']], 'garantia_dias' => 90, 'firma' => $this->firma()])->assertRedirect();

        $o->refresh();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);
        $this->assertSame($this->validador->id, $o->validada_por);
        $this->assertSame(2, $o->validaciones()->count());
        $this->get(route('st.reporte', $o))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->portal($o)->assertSee('Listo para entrega')->assertSee('Reporte de servicio');
        $this->get(route('publico.servicio.reporte', $o->public_token))->assertOk();
    }

    public function test_decision_por_otro_canal_exige_permiso_guarda_evidencia_y_queda_en_auditoria(): void
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);

        $this->actingAs($this->ingeniero)->post(route('st.presupuestos.decision', [$o, $p]), ['decision' => 'aprobado'])->assertForbidden();
        $this->actingAs($this->coordinador)->post(route('st.presupuestos.decision', [$o, $p]), ['decision' => 'aprobado', 'nombre' => 'Dra. Ruiz', 'canal' => 'whatsapp',
            'evidencia' => UploadedFile::fake()->image('captura.png')])->assertRedirect();

        $d = $p->decisiones()->firstOrFail();
        $this->assertSame($this->coordinador->id, $d->capturado_por);
        $this->assertSame('whatsapp', $d->canal);
        Storage::disk('local')->assertExists($d->evidencia_path);
        $this->assertTrue($o->eventos()->where('tipo', 'presupuesto_aprobado')->where('descripcion', 'like', '%registrado por '.$this->coordinador->name.'%')->exists());
        $this->get(route('st.decisiones.evidencia', [$o, $d]))->assertOk();
    }

    public function test_ningun_canal_obliga_a_subir_archivo(): void
    {
        foreach (['telefono', 'presencial', 'whatsapp', 'correo'] as $canal) {
            $o = $this->ordenPublicada();
            $p = $this->enviarPresupuesto($o);
            $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()->assertSee('Quién respondió')->assertDontSee('Tomar foto');
            $this->post(route('st.presupuestos.decision', [$o, $p]), ['decision' => 'aprobado', 'nombre' => 'Dra. Ruiz', 'canal' => $canal])->assertSessionHasNoErrors();
            $this->assertSame(OrdenServicio::APROBADA, $o->fresh()->estado);
            $this->assertNull($p->decisiones()->firstOrFail()->evidencia_path);
        }
    }

    public function test_en_espera_de_decision_el_ingeniero_no_ve_subir_fotos_salvo_al_editar(): void
    {
        $o = $this->ordenPublicada();
        $this->enviarPresupuesto($o);
        $this->actingAs($this->ingeniero)->get(route('st.show', $o))->assertOk()->assertDontSee('Tomar foto');
        $this->get(route('st.show', [$o, 'editar' => 'diagnostico']))->assertOk()->assertSee('Tomar foto');
    }

    public function test_las_etapas_hechas_quedan_plegadas_y_el_presupuesto_se_puede_editar(): void
    {
        $o = $this->ordenPublicada();
        $p = $this->enviarPresupuesto($o);
        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()
            ->assertSee('Ver datos de la recepción')->assertSee('Ver diagnóstico')->assertDontSee('Ver conceptos')->assertSee('Editar presupuesto');

        $this->aprobarEnPortal($o, $p);
        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()
            ->assertSee('Ver conceptos')->assertSee('Editar presupuesto')->assertDontSee('Ver trabajos y evidencia');

        $o = $this->repararYMandarAValidar($o->fresh());
        $this->get(route('st.show', $o))->assertOk()->assertSee('Ver trabajos y evidencia')->assertDontSee('Tomar foto');
        // Al editar, el diagnóstico se abre completo.
        $this->get(route('st.show', [$o, 'editar' => 'diagnostico']))->assertOk()->assertDontSee('Ver diagnóstico')->assertSee('Tomar foto');
    }

    public function test_espera_de_refaccion_avisa_al_cliente_y_se_reanuda(): void
    {
        $o = $this->ordenPublicada();
        $this->aprobarEnPortal($o, $this->enviarPresupuesto($o));
        $this->actingAs($this->ingeniero)->post(route('st.reparacion.iniciar', $o));

        $this->post(route('st.espera', $o), ['motivo' => 'Tarjeta pedida a Olympus', 'fecha_estimada' => today()->addDays(7)->toDateString()])->assertRedirect();
        $o->refresh();
        $this->assertSame(OrdenServicio::ESPERA_REFACCION, $o->estado);
        $this->portal($o)->assertSee('Esperando refacción')->assertSee(today()->addDays(7)->format('d/m/Y'))->assertDontSee('pedida a Olympus');

        $this->actingAs($this->ingeniero)->post(route('st.reanudar', $o))->assertRedirect();
        $this->assertSame(OrdenServicio::EN_REPARACION, $o->fresh()->estado);
    }

    public function test_un_cliente_no_puede_decidir_ni_ver_el_presupuesto_de_otra_orden(): void
    {
        $mia = $this->ordenPublicada();
        $ajena = $this->ordenPublicada();
        $pAjeno = $this->enviarPresupuesto($ajena);

        Auth::forgetGuards();
        $this->get(route('publico.servicio.presupuesto', [$mia->public_token, $pAjeno->id]))->assertNotFound();
        $this->post(route('publico.servicio.decidir', [$mia->public_token, $pAjeno->id]), ['decision' => 'aprobado', 'nombre' => 'X', 'acepto' => 1])->assertNotFound();
        $this->assertSame(PresupuestoServicio::ENVIADO, $pAjeno->fresh()->estado);
    }

    public function test_la_bandeja_y_el_detalle_cargan_en_cada_estado(): void
    {
        $o = $this->ordenPublicada();
        $this->aprobarEnPortal($o, $this->enviarPresupuesto($o));
        $this->actingAs($this->coordinador)->get(route('st.show', $o))->assertOk()->assertSee('Presupuesto')->assertSee('Autorizado');
        $this->get(route('st.index', ['estado' => 'aprobada,en_reparacion,espera_refaccion']))->assertOk()->assertSee($o->folio);
        $this->actingAs($this->validador)->get(route('st.validacion.cola'))->assertOk();
        $this->get(route('st.criterios.index'))->assertOk();
        $this->post(route('st.criterios.store'), ['criterio' => 'Fuga de corriente < 100 µA'])->assertRedirect();
        $this->assertDatabaseHas('criterios_validacion', ['criterio' => 'Fuga de corriente < 100 µA']);
    }
}
