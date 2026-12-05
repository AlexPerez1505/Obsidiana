<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/**
 * El buscador de Entrada / Salida encuentra por etiqueta, serie y equipo,
 * aunque la pieza ya se haya vendido, y enseña etiqueta y serie.
 */
class BuscadorMovimientosTest extends TestCase
{
    use RefreshDatabase, UsaApi;

    /** @return array{0: InventoryMovement, 1: \App\Models\ProductoSerial} */
    private function entrada(): array
    {
        $producto = Producto::create(['tipo_equipo' => 'Torre', 'subtipo' => 'Clarificador', 'marca' => 'Stryker', 'modelo' => 'Clarity', 'stock' => 0]);
        $producto->agregarUnidades(1, ['SN-BUS-77']);
        $pieza = $producto->seriales()->firstOrFail();

        $mov = InventoryMovement::create([
            'folio' => 'ENT-2026-9901',
            'movement_type' => InventoryMovement::TYPE_ENTRY,
            'item_type' => InventoryMovement::ITEM_PRODUCT,
            'item_id' => $producto->id,
            'item_name' => 'STRYKER CLARITY',
            'quantity' => 1,
            'unit' => 'Pza',
            'warehouse' => 'Almacen Central',
            'item_code' => 'STR-1',
            'stock_before' => 0,
            'stock_after' => 1,
            'movement_date' => now()->toDateString(),
        ]);
        $pieza->update(['inventory_movement_id' => $mov->id]);

        return [$mov, $pieza->refresh()];
    }

    public function test_el_listado_encuentra_por_etiqueta_serie_y_marca_y_las_ensena(): void
    {
        [$mov, $pieza] = $this->entrada();
        $admin = $this->usuarioApi([], true);

        foreach ([$pieza->codigo, 'SN-BUS-77', 'stryker clarity'] as $texto) {
            $this->actingAs($admin)
                ->get(route('inventory.movimientos.index', ['search' => $texto]))
                ->assertOk()
                ->assertSee($mov->folio)
                ->assertSee($pieza->codigo)
                ->assertSee('SN-BUS-77');
        }

        $this->actingAs($admin)
            ->get(route('inventory.movimientos.index', ['search' => 'no-existe-xyz']))
            ->assertOk()
            ->assertDontSee($mov->folio);
    }

    public function test_el_buscador_rapido_sigue_encontrando_la_pieza_vendida(): void
    {
        [$mov, $pieza] = $this->entrada();
        $pieza->update(['vendido' => true, 'vendido_en' => now()]);

        $this->actingAs($this->usuarioApi(['inventario.ver']))
            ->getJson(route('inventory.movimientos.buscar', ['q' => 'BUS-77']))
            ->assertOk()
            ->assertJsonPath('piezas.0.etiqueta', $pieza->codigo)
            ->assertJsonPath('piezas.0.serie', 'SN-BUS-77')
            ->assertJsonPath('piezas.0.vendida', true)
            ->assertJsonPath('piezas.0.estado', 'Vendida')
            ->assertJsonPath('piezas.0.url', route('inventory.movimientos.show', $mov));

        $this->actingAs($this->usuarioApi(['inventario.ver']))
            ->getJson(route('inventory.movimientos.buscar', ['q' => 'x']))
            ->assertOk()
            ->assertJsonCount(0, 'piezas');
    }
}
