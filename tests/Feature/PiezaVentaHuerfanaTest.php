<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Producto;
use App\Models\ProductoSerial;
use App\Models\Venta;
use App\Models\VentaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/**
 * Una pieza marcada como vendida cuya venta ya no existe (o se canceló) se
 * puede regresar a stock o eliminar; con venta vigente, no.
 */
class PiezaVentaHuerfanaTest extends TestCase
{
    use RefreshDatabase, UsaApi;

    private function pieza(): ProductoSerial
    {
        $producto = Producto::create(['tipo_equipo' => 'Torre', 'marca' => 'Olympus', 'modelo' => 'CV-170', 'stock' => 0]);
        $producto->agregarUnidades(1, ['SN-HUERF-1']);

        return $producto->seriales()->firstOrFail();
    }

    private function venderCon(ProductoSerial $pieza, string $estado = 'confirmada', ?Customer $cliente = null): Venta
    {
        $cliente ??= Customer::create(['nombre' => 'PRUEBA', 'apellido' => 'CLIENTE', 'activo' => true]);
        $venta = Venta::create(['folio' => 'V-H-'.uniqid(), 'customer_id' => $cliente->id, 'estado' => $estado, 'total' => 5000]);
        $item = VentaItem::create(['venta_id' => $venta->id, 'producto_id' => $pieza->producto_id, 'nombre' => 'TORRE', 'cantidad' => 1, 'precio_unitario' => 10]);
        $pieza->update(['vendido' => true, 'vendido_en' => now(), 'venta_item_id' => $item->id, 'estado' => 'vendido']);
        $pieza->producto->recalcularStock();

        return $venta;
    }

    public function test_detecta_cuando_la_venta_no_existe_o_esta_cancelada(): void
    {
        $pieza = $this->pieza();
        $this->assertFalse($pieza->ventaHuerfana());

        $venta = $this->venderCon($pieza);
        $this->assertFalse($pieza->fresh()->ventaHuerfana());

        $venta->update(['estado' => 'cancelada']);
        $this->assertTrue($pieza->fresh()->ventaHuerfana());

        $pieza->update(['venta_item_id' => null]);
        $this->assertTrue($pieza->fresh()->ventaHuerfana());
    }

    public function test_regresa_a_stock_la_pieza_sin_venta(): void
    {
        $pieza = $this->pieza();
        $venta = $this->venderCon($pieza);
        VentaItem::where('venta_id', $venta->id)->delete();
        $venta->delete();
        $this->assertSame(0, (int) $pieza->producto->fresh()->stock);

        $this->actingAs($this->usuarioApi(['inventario.ver', 'inventario.editar']))
            ->post(route('inventory.productos.seriales.regresar', $pieza))
            ->assertRedirect()
            ->assertSessionHas('status');

        $pieza->refresh();
        $this->assertFalse((bool) $pieza->vendido);
        $this->assertNull($pieza->venta_item_id);
        $this->assertSame('disponible', $pieza->estado);
        $this->assertSame(1, (int) $pieza->producto->fresh()->stock);
    }

    public function test_con_venta_vigente_no_se_regresa_ni_se_elimina(): void
    {
        $pieza = $this->pieza();
        $this->venderCon($pieza);
        $yo = $this->usuarioApi(['inventario.ver', 'inventario.editar', 'inventario.eliminar']);

        $this->actingAs($yo)->post(route('inventory.productos.seriales.regresar', $pieza))->assertSessionHasErrors('serial');
        $this->actingAs($yo)->delete(route('inventory.productos.seriales.destroy', $pieza))->assertSessionHasErrors('serial');

        $this->assertTrue((bool) $pieza->fresh()->vendido);
    }

    public function test_elimina_la_pieza_y_la_entrada_cuando_la_venta_se_cancelo(): void
    {
        $pieza = $this->pieza();
        $this->venderCon($pieza)->update(['estado' => 'cancelada']);
        $yo = $this->usuarioApi(['inventario.ver', 'inventario.eliminar']);

        $mov = InventoryMovement::create([
            'folio' => 'ENT-2026-9911', 'movement_type' => InventoryMovement::TYPE_ENTRY,
            'item_type' => InventoryMovement::ITEM_PRODUCT, 'item_id' => $pieza->producto_id,
            'item_name' => 'OLYMPUS', 'quantity' => 1, 'unit' => 'Pza', 'warehouse' => 'Almacen Central',
            'item_code' => 'OLY-1', 'stock_before' => 0, 'stock_after' => 1, 'movement_date' => now()->toDateString(),
        ]);
        $pieza->update(['inventory_movement_id' => $mov->id]);

        // El detalle de la entrada ofrece regresar o eliminar, con el modal del sistema.
        $this->actingAs($yo)->get(route('inventory.movimientos.show', $mov))
            ->assertOk()
            ->assertSee('Venta no cuadra')
            ->assertSee('¿Regresar a stock?')
            ->assertSee('data-confirm-title="¿Eliminar la pieza?"', false);

        $this->actingAs($yo)->delete(route('inventory.movimientos.destroy', $mov))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('producto_seriales', ['id' => $pieza->id]);
    }

    public function test_venta_duplicada_con_el_mismo_equipo_se_puede_regresar(): void
    {
        $producto = Producto::create(['tipo_equipo' => 'Torre', 'marca' => 'Olympus', 'modelo' => 'CV-190', 'stock' => 0]);
        $producto->agregarUnidades(2, ['SN-DUP-1', 'SN-DUP-2']);
        [$a, $b] = $producto->seriales()->orderBy('id')->get()->all();
        $cliente = Customer::create(['nombre' => 'PRUEBA', 'apellido' => 'DUPLICADA', 'activo' => true]);

        $original = $this->venderCon($a, 'confirmada', $cliente);
        $copia = $this->venderCon($b, 'confirmada', $cliente);

        // La original se ve igual de duplicada que la copia; las dos se pueden liberar.
        $this->assertStringContainsString($original->folio, (string) $b->fresh()->problemaDeVenta());

        $this->actingAs($this->usuarioApi(['inventario.ver', 'inventario.editar']))
            ->post(route('inventory.productos.seriales.regresar', $b))
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) $b->fresh()->vendido);
        $this->assertSame(1, (int) $producto->fresh()->stock);
        $this->assertDatabaseHas('ventas', ['id' => $copia->id]);
    }

    public function test_renglon_con_piezas_de_mas_no_cuadra(): void
    {
        $producto = Producto::create(['tipo_equipo' => 'Torre', 'marca' => 'Olympus', 'modelo' => 'CV-150', 'stock' => 0]);
        $producto->agregarUnidades(2, ['SN-MAS-1', 'SN-MAS-2']);
        [$a, $b] = $producto->seriales()->orderBy('id')->get()->all();
        $this->venderCon($a);
        $b->update(['vendido' => true, 'venta_item_id' => $a->fresh()->venta_item_id, 'estado' => 'vendido']);

        $this->assertStringContainsString('2 piezas ligadas y solo vendió 1', (string) $b->fresh()->problemaDeVenta());
    }

    public function test_un_admin_puede_sacar_una_pieza_de_una_venta_vigente(): void
    {
        $pieza = $this->pieza();
        $venta = $this->venderCon($pieza);
        $this->assertNull($pieza->fresh()->problemaDeVenta());

        $this->actingAs($this->usuarioApi([], true))
            ->post(route('inventory.productos.seriales.regresar', $pieza))
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) $pieza->fresh()->vendido);
        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'estado' => 'confirmada']);
    }
}
