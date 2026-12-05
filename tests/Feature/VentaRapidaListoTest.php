<?php

namespace Tests\Feature;

use App\Models\Cobro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsaApi;
use Tests\Feature\Api\V1\Ventas\Concerns\DatosDeVentas;
use Tests\TestCase;

/**
 * Al cobrar una venta rápida, los botones del modal llevan a lo que la
 * persona sí puede abrir: su recibo siempre, la venta solo con permiso.
 */
class VentaRapidaListoTest extends TestCase
{
    use DatosDeVentas, RefreshDatabase, UsaApi;

    public function test_quien_cobra_descarga_su_recibo_aunque_no_vea_cobranza(): void
    {
        $vendedor = $this->usuarioApi(['ventas.crear']);
        $producto = $this->productoConUnidades(1, precio: 300);

        $res = $this->actingAs($vendedor)->postJson(route('commercial.ventas.rapida.store'), [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 300]], 'metodo' => 'efectivo',
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('ver', null);

        $cobro = Cobro::firstOrFail();
        $this->assertSame(route('commercial.ventas.rapida.recibo', $cobro), $res->json('recibo'));

        $this->actingAs($vendedor)->get($res->json('recibo'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Otra persona que no lo cobró y no ve cobranza no lo descarga.
        $this->actingAs($this->usuarioApi(['ventas.crear']))->get($res->json('recibo'))->assertForbidden();
    }

    public function test_con_permiso_de_ver_ventas_trae_la_liga_a_la_venta_y_la_pantalla_trae_el_modal(): void
    {
        $admin = $this->usuarioApi([], true);
        $producto = $this->productoConUnidades(1, precio: 300);

        $this->actingAs($admin)->get(route('commercial.ventas.rapida.index'))
            ->assertOk()
            ->assertSee('data-live="off"', false)
            ->assertSee('Venta cobrada')
            ->assertSee('Recibo PDF');

        $res = $this->actingAs($admin)->postJson(route('commercial.ventas.rapida.store'), [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 300]], 'metodo' => 'efectivo',
        ])->assertOk();

        $this->assertNotNull($res->json('ver'));
        $this->actingAs($admin)->get($res->json('ver'))->assertOk();
    }
}
