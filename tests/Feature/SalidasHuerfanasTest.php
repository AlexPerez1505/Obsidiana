<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\ProductoSerial;
use App\Models\Venta;
use App\Services\Ventas\RegistroDeVentas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\UsaApi;
use Tests\Feature\Api\V1\Ventas\Concerns\DatosDeVentas;
use Tests\TestCase;

/**
 * Salidas ligadas a su venta por id, cancelables cuando su venta ya no
 * existe o está cancelada, folios que no se reusan y cancelar una venta
 * que deja la salida "Cancelada" en el historial con el stock de vuelta.
 */
class SalidasHuerfanasTest extends TestCase
{
    use DatosDeVentas, RefreshDatabase, UsaApi;

    private function admin()
    {
        return $this->usuarioApi([], true, ['password' => Hash::make('secreto-123')]);
    }

    /** @return array{0: Venta, 1: InventoryMovement, 2: \App\Models\Producto} */
    private function ventaConSalida($vendedor, int $piezas = 1): array
    {
        $producto = $this->productoConUnidades($piezas + 1);
        $venta = $this->ventaDe($vendedor, [
            'customer_id' => $this->cliente()->id,
            'items' => [$this->renglonProducto($producto, $piezas, 1000)],
        ]);
        $salida = InventoryMovement::where('movement_type', 'salida')->where('venta_id', $venta->id)->firstOrFail();

        return [$venta, $salida, $producto->refresh()];
    }

    public function test_la_salida_nueva_se_liga_por_id_y_bloquea_cancelar_con_venta_activa(): void
    {
        $admin = $this->admin();
        [$venta, $salida, $producto] = $this->ventaConSalida($admin);
        $this->assertSame($venta->folio, $salida->reference);
        $this->assertSame(1, (int) $producto->stock);

        $this->actingAs($admin)->post(route('inventory.movimientos.cancelarSalida', $salida))
            ->assertSessionHasErrors('cancelar_salida');

        $this->assertFalse($salida->fresh()->salidaCancelada());
        $this->assertSame(1, (int) $producto->fresh()->stock);

        // "Ir a la orden de salida" sale por el id de la venta.
        $this->assertSame($venta->ordenSalida?->id, app(\App\Services\Inventario\EntradasDeInventario::class)->ordenDeSalida($salida)?->id);
    }

    public function test_cancelar_salida_huerfana_regresa_el_stock_y_la_conserva(): void
    {
        $admin = $this->admin();
        [$venta, $salida, $producto] = $this->ventaConSalida($admin);

        // Así quedaron las de noviembre: la venta se borró a mano, sin pasar por el sistema.
        \DB::table('venta_items')->where('venta_id', $venta->id)->delete();
        \DB::table('ventas')->where('id', $venta->id)->delete();
        $this->assertNull($salida->fresh()->venta_id);
        $this->assertSame(1, (int) $producto->fresh()->stock);

        // Otra venta nueva toma un folio: no debe confundirse con la salida vieja.
        [$nueva] = $this->ventaConSalida($admin);
        $this->assertNotSame($venta->folio, $nueva->folio);

        $this->actingAs($admin)->post(route('inventory.movimientos.cancelarSalida', $salida))
            ->assertSessionHasNoErrors();

        $salida->refresh();
        $this->assertTrue($salida->salidaCancelada());
        $this->assertSame('Cancelada: su venta ya no existe', $salida->metadata['salida_cancelada_motivo']);
        $this->assertSame(2, (int) $producto->fresh()->stock);
        $this->assertSame(0, ProductoSerial::where('producto_id', $producto->id)->where('vendido', true)->count());
    }

    public function test_cancelar_salida_de_venta_cancelada(): void
    {
        $admin = $this->admin();
        [$venta, $salida, $producto] = $this->ventaConSalida($admin);

        // Venta marcada cancelada sin pasar por el flujo (como datos viejos).
        $venta->update(['estado' => 'cancelada']);

        $this->actingAs($admin)->post(route('inventory.movimientos.cancelarSalida', $salida))
            ->assertSessionHasNoErrors();

        $this->assertTrue($salida->fresh()->salidaCancelada());
        $this->assertSame(2, (int) $producto->fresh()->stock);
    }

    public function test_cancelar_venta_deja_la_salida_cancelada_y_regresa_el_stock(): void
    {
        $admin = $this->admin();
        [$venta, $salida, $producto] = $this->ventaConSalida($admin, 2);
        $this->assertSame(1, (int) $producto->stock);

        $this->actingAs($admin);
        app(RegistroDeVentas::class)->cancelar($venta, 'Cliente desistió', 'secreto-123', $admin);

        $salida = InventoryMovement::find($salida->id);
        $this->assertNotNull($salida, 'La salida ya no se borra.');
        $this->assertTrue($salida->salidaCancelada());
        $this->assertSame("Devolución por cancelación de {$venta->folio}", $salida->metadata['salida_cancelada_motivo']);
        $this->assertSame(3, (int) $producto->fresh()->stock);
    }

    public function test_eliminar_venta_solo_admin_y_ya_no_la_borra(): void
    {
        $vendedor = $this->usuarioApi(['ventas.ver', 'ventas.crear', 'ventas.eliminar']);
        [$venta, $salida, $producto] = $this->ventaConSalida($vendedor);

        $this->actingAs($vendedor)->delete(route('commercial.ventas.destroy', $venta))->assertSessionHasErrors();
        $this->assertNotSame('cancelada', $venta->fresh()->estado);

        $this->actingAs($this->admin())->delete(route('commercial.ventas.destroy', $venta))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'estado' => 'cancelada']);
        $this->assertTrue($salida->fresh()->salidaCancelada());
        $this->assertSame(2, (int) $producto->fresh()->stock);
        $this->assertFalse(\Route::has('commercial.ventas.destroyDefinitivo'));
    }

    public function test_si_una_venta_se_borra_sus_salidas_se_cancelan(): void
    {
        $admin = $this->admin();
        [$venta, $salida, $producto] = $this->ventaConSalida($admin);

        $venta->delete();

        $this->assertTrue($salida->fresh()->salidaCancelada());
        $this->assertSame(2, (int) $producto->fresh()->stock);
    }

    public function test_los_folios_no_se_reusan_al_borrar(): void
    {
        $admin = $this->admin();
        [$a] = $this->ventaConSalida($admin);
        [$b] = $this->ventaConSalida($admin);
        $folioB = $b->folio;

        \DB::table('venta_items')->where('venta_id', $b->id)->delete();
        \DB::table('ventas')->where('id', $b->id)->delete();
        \DB::table('folio_consecutivos')->delete(); // aun sin contador, no se reusa: lo protege la salida vieja

        [$c] = $this->ventaConSalida($admin);
        $this->assertNotSame($folioB, $c->folio);
        $this->assertGreaterThan((int) substr($folioB, -4), (int) substr($c->folio, -4));

        $cot1 = \App\Models\Cotizacion::siguienteFolio();
        $cot2 = \App\Models\Cotizacion::siguienteFolio();
        $this->assertNotSame($cot1, $cot2);
        $this->assertNotSame(InventoryMovement::siguienteFolio('salida'), InventoryMovement::siguienteFolio('salida'));
        $this->assertNotSame(\App\Models\OrdenSalida::siguienteFolio(), \App\Models\OrdenSalida::siguienteFolio());
    }

    public function test_el_formulario_de_venta_trae_las_piezas_disponibles(): void
    {
        $admin = $this->admin();
        [$venta, , $producto] = $this->ventaConSalida($admin);
        $producto->update(['stock' => 0]); // campo desfasado: no debe importar

        $inicial = \App\Support\DocumentoInitial::build($venta->load('items'));
        // 1 propia (ya vendida en esta venta) + 1 libre.
        $this->assertSame(2, $inicial['items'][0]['stock']);
        $this->assertCount(1, $inicial['items'][0]['seriales']);

        $this->artisan('inventario:recalcular-stock')->assertSuccessful();
        $this->assertSame(1, (int) $producto->fresh()->stock);
    }

    public function test_el_llenado_no_liga_salidas_viejas_a_ventas_nuevas_con_el_folio_reusado(): void
    {
        $admin = $this->admin();
        [$venta, $valida, $producto] = $this->ventaConSalida($admin);

        // Salida vieja de noviembre con el mismo folio en texto y un renglón que ya no existe.
        $vieja = InventoryMovement::create([
            'folio' => 'SAL-2026-0030', 'movement_type' => 'salida', 'item_type' => 'producto', 'item_id' => $producto->id,
            'item_code' => (string) $producto->id, 'item_name' => 'CLARITY', 'warehouse' => 'Almacen Central', 'quantity' => 1, 'unit' => 'Pza',
            'stock_before' => 1, 'stock_after' => 0, 'reference' => $venta->folio, 'movement_date' => now()->subDays(20)->toDateString(),
            'metadata' => ['venta_item_id' => 999999],
        ]);
        \DB::table('inventory_movements')->whereIn('id', [$valida->id, $vieja->id])->update(['venta_id' => null]);

        (require database_path('migrations/2026_12_05_000001_folios_consecutivos_y_venta_en_salidas.php'))->up();

        $this->assertSame($venta->id, $valida->fresh()->venta_id);
        $this->assertNull($vieja->fresh()->venta_id);

        // Y la vieja se puede cancelar desde la interfaz; la válida no.
        $this->actingAs($admin)->post(route('inventory.movimientos.cancelarSalida', $vieja))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('inventory.movimientos.cancelarSalida', $valida))->assertSessionHasErrors('cancelar_salida');
    }
}
