<?php

namespace Tests\Feature;

use App\Models\OrdenSalida;
use App\Services\Almacen\CotejoDeSalida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsaApi;
use Tests\Feature\Api\V1\Ventas\Concerns\DatosDeVentas;
use Tests\TestCase;

/**
 * La hoja de cotejo pone lo vendido junto a lo que sale y dice en
 * palabras lo que no cuadra.
 */
class CotejoDeSalidaTest extends TestCase
{
    use DatosDeVentas, RefreshDatabase, UsaApi;

    private function orden(): OrdenSalida
    {
        $admin = $this->usuarioApi([], true);
        $producto = $this->productoConUnidades(2, ['SN-COT-1', 'SN-COT-2']);
        $venta = $this->ventaDe($admin, [
            'customer_id' => $this->cliente()->id,
            'items' => [$this->renglonProducto($producto, 1, 1000), $this->renglonEquipo(5000, 'Torre de cirugía')],
        ]);

        return $venta->ordenSalida()->firstOrFail();
    }

    public function test_cuando_todo_coincide_cuadra(): void
    {
        $cotejo = app(CotejoDeSalida::class)->armar($this->orden());

        $this->assertSame(2, $cotejo['filas']->count());
        $this->assertSame(0, $cotejo['revisar'], json_encode($cotejo['filas']->pluck('avisos')));
        $this->assertSame(1, $cotejo['filas'][0]['piezas']->count());
    }

    public function test_dice_lo_que_no_cuadra(): void
    {
        $orden = $this->orden();
        $vendido = $orden->venta->items()->whereNotNull('producto_id')->firstOrFail();
        $vendido->update(['no_series' => 'SN-OTRA']);
        $orden->items()->where('venta_item_id', $vendido->id)->update(['cantidad' => 2]);

        $cotejo = app(CotejoDeSalida::class)->armar($orden->fresh());
        $fila = $cotejo['filas']->firstWhere(fn ($f) => $f['vendido']->id === $vendido->id);

        $this->assertFalse($fila['cuadra']);
        $this->assertContains('La orden saca 2 y se vendieron 1', $fila['avisos']);
        $this->assertContains('La serie vendida SN-OTRA no es la que sale', $fila['avisos']);
    }

    public function test_el_pdf_se_descarga_desde_la_orden(): void
    {
        $orden = $this->orden();
        $yo = $this->usuarioApi(['salidas.ver']);

        $this->actingAs($yo)->get(route('inventory.salidas.show', $orden))
            ->assertOk()->assertSee(route('inventory.salidas.cotejo', $orden), false);

        $res = $this->actingAs($yo)->get(route('inventory.salidas.cotejo', $orden))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        @file_put_contents(sys_get_temp_dir().'/cotejo-prueba.pdf', $res->getContent());

        $this->actingAs($this->usuarioApi([]))->get(route('inventory.salidas.cotejo', $orden))->assertForbidden();
    }
}
