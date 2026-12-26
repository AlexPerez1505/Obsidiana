<?php

namespace Tests\Feature;

use App\Models\Cobro;
use App\Models\Customer;
use App\Models\OrdenServicio;
use App\Models\PresupuestoServicio;
use App\Models\User;
use App\Models\Venta;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Services\ServicioTecnico\Presupuestos;
use App\Services\ServicioTecnico\Reparaciones;
use App\Services\Ventas\OperacionRechazada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

class ServicioTecnicoEtapa3Test extends TestCase
{
    use DatabaseTransactions, UsaApi;

    private User $coordinador;
    private User $ingeniero;
    private User $validador;
    private User $mostrador;
    private Customer $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->coordinador = $this->usuario(['st.ver', 'st.ver_todas', 'st.asignar', 'st.recibir', 'st.presupuestar', 'st.vender', 'st.devolver', 'cobranza.ver', 'ventas.ver']);
        $this->ingeniero = $this->usuario(['st.ver', 'st.diagnosticar']);
        $this->validador = $this->usuario(['st.ver', 'st.validar']);
        $this->mostrador = $this->usuario(['st.ver', 'st.ver_todas', 'st.devolver']);
        $this->cliente = Customer::create(['nombre' => 'HOSPITAL E3 '.Str::random(5), 'activo' => true, 'etapa' => 'cliente']);
    }

    private function usuario(array $permisos): User
    {
        $u = $this->usuarioApi($permisos);
        $u->setAttribute('ficha_completada', true);

        return $u;
    }

    private function firma(): string
    {
        $im = imagecreatetruecolor(300, 120);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imageline($im, 20, 90, 280, 30, imagecolorallocate($im, 10, 10, 10));
        ob_start();
        imagepng($im);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    /** Orden recibida y con diagnóstico publicado (con o sin cargo de diagnóstico). */
    private function diagnosticada(bool $cargo = true): OrdenServicio
    {
        $svc = app(OrdenesServicio::class);
        $o = $svc->recibir([
            'customer_id' => $this->cliente->id, 'contacto_nombre' => 'Dra. Ruiz', 'tipo' => 'Procesador de video', 'marca' => 'Olympus',
            'modelo' => 'CV-190', 'serie' => 'E3-'.Str::random(6), 'llegada' => 'paqueteria', 'guia_entrada' => 'G-3',
            'falla_reportada' => 'Sin imagen', 'condicion_fisica' => 'Rayón en tapa',
            'acepta_cargo_diagnostico' => $cargo, 'cargo_diagnostico' => $cargo ? 1160 : null,
        ], [UploadedFile::fake()->image('a.jpg')], $this->coordinador);
        $svc->asignar($o, $this->ingeniero->id, null, $this->coordinador);
        $svc->guardarDiagnostico($o->fresh(), ['falla_confirmada' => 'U14', 'diagnostico_cliente' => 'Tarjeta dañada.', 'trabajo_sugerido' => 'Cambiarla.',
            'pruebas' => [['prueba' => 'Video', 'resultado' => 'falla']]], $this->ingeniero);
        $svc->publicarDiagnostico($o->fresh(), $this->ingeniero);

        return $o->fresh();
    }

    private function presupuesto(OrdenServicio $o, string $tipo, array $conceptos): PresupuestoServicio
    {
        $ps = app(Presupuestos::class);
        $p = $ps->nuevo($o->fresh(), $tipo, $this->coordinador);
        $p = $ps->guardar($p, ['conceptos' => $conceptos, 'aplica_iva' => true, 'vigencia_hasta' => today()->addDays(10)->toDateString()], $this->coordinador);
        $ps->enviar($p, $this->coordinador);

        return $ps->decidir($p->fresh(), PresupuestoServicio::APROBADO, ['nombre' => 'Dra. Ruiz'], null);
    }

    /** Reparada con trabajo adicional aprobado y validada: lista para devolución. */
    private function lista(): OrdenServicio
    {
        $o = $this->diagnosticada();
        $this->presupuesto($o, 'base', [
            ['categoria' => 'refaccion', 'descripcion' => 'Tarjeta de video', 'cantidad' => 1, 'precio_unitario' => 10000],
            ['categoria' => 'mano_obra', 'descripcion' => 'Mano de obra', 'cantidad' => 2, 'precio_unitario' => 1500],
        ]);
        $rep = app(Reparaciones::class);
        $rep->iniciar($o->fresh(), $this->ingeniero);
        $this->presupuesto($o, 'ampliacion', [['categoria' => 'refaccion', 'descripcion' => 'Fuente de poder', 'cantidad' => 1, 'precio_unitario' => 2000]]);
        $rep->registrar($o->fresh(), ['tipo' => 'trabajo', 'descripcion' => 'Cambio de tarjeta y fuente'], $this->ingeniero);
        app(OrdenesServicio::class)->agregarEvidencias($o->fresh(), [UploadedFile::fake()->image('d.jpg')], 'reparacion', true, $this->ingeniero, 'despues');
        $rep->enviarAValidacion($o->fresh(), $this->ingeniero);
        $rep->validar($o->fresh(), ['pruebas' => [['prueba' => 'Imagen', 'resultado' => 'ok']], 'firma' => $this->firma()], $this->validador);

        return $o->fresh();
    }

    public function test_la_venta_lleva_lo_aprobado_sin_recaptura_y_nunca_se_duplica(): void
    {
        $o = $this->lista();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);

        $this->actingAs($this->ingeniero)->post(route('st.venta', $o))->assertForbidden();
        $this->actingAs($this->coordinador)->post(route('st.venta', $o))->assertRedirect();
        $this->post(route('st.venta', $o))->assertRedirect(); // doble clic

        $this->assertSame(1, Venta::where('orden_servicio_id', $o->id)->count());
        $v = $o->fresh()->venta;
        // 10000 + 2×1500 + 2000 = 15000 + IVA.
        $this->assertEqualsWithDelta(17400.0, (float) $v->total, 0.001);
        $this->assertEqualsWithDelta($o->totalAutorizado(), (float) $v->total, 0.001);
        $this->assertSame(['servicio'], $v->items->pluck('tipo_item')->unique()->values()->all());
        $this->assertSame(3, $v->items->count());
        $this->assertTrue($v->items->contains(fn ($i) => $i->nombre === '[Adicional] Fuente de poder'));
        $this->assertSame(2, $v->items->firstWhere('nombre', 'Mano de obra')->cantidad);

        // Desde Ventas no se edita, y no genera pólizas de garantía por unidad.
        $this->expectException(OperacionRechazada::class);
        try {
            $this->assertCount(0, app(\App\Services\Garantias\GeneradorDeGarantias::class)->unidades($v));
        } finally {
            app(\App\Services\Ventas\RegistroDeVentas::class)->asegurarEditable($v);
        }
    }

    public function test_no_se_entrega_con_saldo_de_contado_y_si_a_credito_quedando_entregado_con_saldo(): void
    {
        $o = $this->lista();

        // Sin venta ni "sin cargos" no se entrega.
        $this->actingAs($this->mostrador)->post(route('st.entregar', $o), ['modalidad' => 'instalaciones', 'recibe_nombre' => 'Dra. Ruiz', 'firma' => $this->firma()])
            ->assertSessionHasErrors('orden');

        // De contado con saldo: tampoco (y "con_saldo" sin el permiso no cuenta).
        $this->actingAs($this->coordinador)->post(route('st.venta', $o));
        $this->actingAs($this->mostrador)->post(route('st.entregar', $o), ['modalidad' => 'instalaciones', 'recibe_nombre' => 'Dra. Ruiz', 'firma' => $this->firma(), 'con_saldo' => 1])
            ->assertSessionHasErrors('orden');
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->fresh()->estado);

        // A crédito sí: entregado y saldo pendiente al mismo tiempo.
        $o->update(['credito_dias' => 30, 'vence_cobro' => today()->addDays(30)]);
        $this->actingAs($this->mostrador)->post(route('st.entregar', $o), ['modalidad' => 'instalaciones', 'recibe_nombre' => 'Dra. Ruiz', 'firma' => $this->firma()])
            ->assertSessionHasNoErrors();
        $o->refresh();
        $this->assertSame(OrdenServicio::ENTREGADA, $o->estado);
        $this->assertSame('entregado', $o->estado_entrega);
        $this->assertTrue($o->entregada_con_saldo);
        $this->assertSame(['Saldo pendiente', 'warn'], $o->estadoCobro());
        Storage::disk('local')->assertExists($o->recibe_firma_path);

        Auth::forgetGuards();
        $this->flushSession();
        $this->get(route('publico.servicio', $o->public_token))->assertSee('Equipo entregado')->assertSee('Saldo pendiente')
            ->assertSee('$17,400.00')->assertSee('Documento de venta')->assertSee('Reporte de servicio');
        $this->get(route('publico.servicio.reporte', $o->public_token))->assertOk();
    }

    public function test_pagada_se_entrega_y_el_estado_de_cobro_sale_de_cobranza(): void
    {
        $o = $this->lista();
        $this->actingAs($this->coordinador)->post(route('st.venta', $o));
        $v = $o->fresh()->venta;
        Cobro::create(['venta_id' => $v->id, 'folio' => Cobro::siguienteFolio(), 'fecha' => today(), 'monto' => 10000, 'metodo' => 'transferencia', 'registrado_por' => $this->coordinador->id]);
        $this->assertSame(['Pago parcial', 'warn'], $o->fresh()->estadoCobro());
        Cobro::create(['venta_id' => $v->id, 'folio' => Cobro::siguienteFolio(), 'fecha' => today(), 'monto' => 7400, 'metodo' => 'efectivo', 'registrado_por' => $this->coordinador->id]);
        $this->assertSame(['Pagado', 'ok'], $o->fresh()->estadoCobro());

        $this->actingAs($this->mostrador)->post(route('st.entregar', $o), ['modalidad' => 'instalaciones', 'recibe_nombre' => 'Dra. Ruiz',
            'acuse' => UploadedFile::fake()->create('acuse.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertFalse($o->fresh()->entregada_con_saldo);

        // Desde Cobranza se llega a la orden que originó el cargo.
        $this->actingAs($this->coordinador)->get(route('commercial.ventas.cobros.index', $v))->assertOk()->assertSee('Orden '.$o->folio);
        $this->get(route('commercial.ventas.show', $v))->assertOk()->assertSee($o->folio);
        // En la bandeja, "con saldo" ya no la lista (el folio sí puede salir en la campana de avisos).
        $fila = 'data-href="'.route('st.show', $o).'"';
        $this->get(route('st.index', ['saldo' => 'con']))->assertDontSee($fila, false);
        $this->get(route('st.index', ['estado' => 'entregada']))->assertSee($fila, false);
    }

    public function test_por_paqueteria_enviado_es_distinto_de_entregado(): void
    {
        $o = $this->lista();
        $this->actingAs($this->coordinador)->post(route('st.venta', $o), ['credito_dias' => 15]);
        $this->assertSame(15, $o->fresh()->credito_dias);

        $this->actingAs($this->mostrador)->post(route('st.entregar', $o), ['modalidad' => 'paqueteria', 'paqueteria' => 'DHL'])->assertSessionHasErrors('guia');
        $this->post(route('st.entregar', $o), ['modalidad' => 'paqueteria', 'paqueteria' => 'DHL', 'guia' => 'dhl-999'])->assertSessionHasNoErrors();
        $o->refresh();
        $this->assertSame(OrdenServicio::LISTA_DEVOLUCION, $o->estado);
        $this->assertSame('enviado', $o->estado_entrega);
        $this->assertSame('DHL-999', $o->guia_salida);

        Auth::forgetGuards();
        $this->flushSession();
        $this->get(route('publico.servicio', $o->public_token))->assertSee('Enviado')->assertSee('DHL-999');

        $this->actingAs($this->mostrador)->post(route('st.confirmar_entrega', $o))->assertSessionHasNoErrors();
        $o->refresh();
        $this->assertSame(OrdenServicio::ENTREGADA, $o->estado);
        $this->assertSame('entregado', $o->estado_entrega);
        // Entregar otra vez no se puede.
        $this->post(route('st.confirmar_entrega', $o))->assertSessionHasErrors('orden');
    }

    public function test_devolucion_sin_reparar_cobra_solo_el_diagnostico_aceptado_o_se_cierra_sin_cargos(): void
    {
        // Con cargo de diagnóstico aceptado al recibir.
        $o = $this->diagnosticada(cargo: true);
        $ps = app(Presupuestos::class);
        $p = $ps->nuevo($o, 'base', $this->coordinador);
        $p = $ps->guardar($p, ['conceptos' => [['descripcion' => 'Reparación', 'precio_unitario' => 9000]], 'aplica_iva' => true, 'vigencia_hasta' => today()->addDay()->toDateString()], $this->coordinador);
        $ps->enviar($p, $this->coordinador);
        $ps->decidir($p->fresh(), PresupuestoServicio::RECHAZADO, ['nombre' => 'Dra. Ruiz', 'motivo' => 'Caro'], null);

        $this->actingAs($this->coordinador)->post(route('st.venta', $o))->assertRedirect();
        $v = $o->fresh()->venta;
        $this->assertEqualsWithDelta(1160.0, (float) $v->total, 0.001);
        $this->assertSame(1, $v->items->count());
        $this->assertStringContainsString('Diagnóstico', $v->items->first()->nombre);

        // Sin cargo aceptado: queda sin cargos sola y solo falta entregarla.
        $o2 = $this->diagnosticada(cargo: false);
        $p2 = $ps->nuevo($o2, 'base', $this->coordinador);
        $p2 = $ps->guardar($p2, ['conceptos' => [['descripcion' => 'Reparación', 'precio_unitario' => 9000]], 'vigencia_hasta' => today()->addDay()->toDateString()], $this->coordinador);
        $ps->enviar($p2, $this->coordinador);
        $ps->decidir($p2->fresh(), PresupuestoServicio::RECHAZADO, ['nombre' => 'X', 'motivo' => 'No'], null);

        $this->actingAs($this->coordinador)->post(route('st.venta', $o2))->assertSessionHasErrors('orden');
        $this->assertSame(['Sin cargos', 'plain'], $o2->fresh()->estadoCobro());
        $entrega = ['modalidad' => 'instalaciones', 'recibe_nombre' => 'X', 'firma' => $this->firma()];
        $this->actingAs($this->mostrador)->get(route('st.show', $o2))->assertOk()->assertSee('igual que al recibirlo');
        $this->post(route('st.entregar', $o2), $entrega)->assertSessionHasErrors('condicion');
        $this->post(route('st.entregar', $o2), $entrega + ['condicion' => 'Como llegó'])->assertSessionHasNoErrors();
        $this->assertSame('Como llegó', $o2->fresh()->condicion_devolucion);
        $this->assertSame('No aprobada · devuelta', $o2->fresh()->estadoLabel());
        $this->get(route('st.show', $o2))->assertOk()->assertSee('Condición en que se devolvió');
        $this->assertSame(OrdenServicio::ENTREGADA, $o2->fresh()->estado);
        $this->assertNull($o2->fresh()->venta);
    }

    public function test_si_la_venta_se_cancela_se_puede_emitir_otra_sin_perder_el_rastro(): void
    {
        $o = $this->lista();
        $this->actingAs($this->coordinador)->post(route('st.venta', $o));
        $v1 = $o->fresh()->venta;
        $v1->forceFill(['estado' => 'cancelada'])->save();

        $this->post(route('st.venta', $o))->assertRedirect();
        $v2 = $o->fresh()->venta;
        $this->assertNotSame($v1->id, $v2->id);
        $this->assertNull($v1->fresh()->orden_servicio_id);
        $this->assertTrue($o->eventos()->where('tipo', 'venta_desligada')->where('descripcion', 'like', '%'.$v1->folio.'%')->exists());
    }
}
