<?php

namespace App\Console\Commands;

use App\Models\InventoryMovement;
use App\Models\Producto;
use Illuminate\Console\Command;

/**
 * Sincroniza el campo stock de cada producto con sus piezas disponibles,
 * que son la fuente única (con ellas se vende). Enseña el antes y el
 * después de los que no cuadraban.
 *
 *   php artisan inventario:recalcular-stock --dry-run   (solo enseña)
 *   php artisan inventario:recalcular-stock             (corrige)
 *   php artisan inventario:recalcular-stock --huerfanas (lista salidas sin venta)
 */
class InventarioRecalcularStock extends Command
{
    protected $signature = 'inventario:recalcular-stock {--dry-run : Solo enseña las diferencias, no guarda} {--huerfanas : Lista además las salidas sin venta vigente}';

    protected $description = 'Iguala el stock de cada producto con sus piezas disponibles';

    public function handle(): int
    {
        $filas = [];

        Producto::query()->withCount('serialesDisponibles')->orderBy('id')
            ->chunkById(200, function ($productos) use (&$filas) {
                foreach ($productos as $p) {
                    $antes = (int) $p->stock;
                    $despues = (int) $p->seriales_disponibles_count;
                    if ($antes === $despues) {
                        continue;
                    }
                    $filas[] = [$p->id, mb_strimwidth(trim($p->nombreVisible().' '.$p->marca.' '.$p->modelo), 0, 48, '…'), $antes, $despues];
                    if (! $this->option('dry-run')) {
                        $p->recalcularStock();
                    }
                }
            });

        if ($filas === []) {
            $this->info('Todo cuadra: el stock de cada producto ya es igual a sus piezas disponibles.');
        } else {
            $this->table(['ID', 'Producto', 'Antes', 'Después'], $filas);
            $this->info(($this->option('dry-run') ? 'Se corregirían ' : 'Se corrigieron ').count($filas).' producto(s).');
        }

        if ($this->option('huerfanas')) {
            $this->huerfanas();
        }

        return self::SUCCESS;
    }

    /** Salidas activas cuya venta no existe o está cancelada: se pueden cancelar desde Entrada/Salida. */
    private function huerfanas(): void
    {
        $filas = InventoryMovement::query()
            ->where('movement_type', InventoryMovement::TYPE_EXIT)
            ->with('venta')
            ->orderBy('id')
            ->get()
            ->reject(fn ($m) => $m->salidaCancelada())
            ->filter(fn ($m) => ! $m->venta || $m->venta->cancelada())
            ->map(fn ($m) => [$m->folio, $m->reference ?: '—', $m->venta_id ?: '—', $m->venta?->estado ?? 'no existe', $m->movement_date?->format('Y-m-d')])
            ->values()->all();

        $this->line('');
        $this->info('Salidas sin venta vigente (cancelables): '.count($filas));
        if ($filas) {
            $this->table(['Folio', 'Folio de venta (texto)', 'venta_id', 'Venta', 'Fecha'], $filas);
        }
    }
}
