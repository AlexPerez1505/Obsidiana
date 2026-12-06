<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| 1. Consecutivos de folio por serie y año: el número nunca se reusa,
|    aunque se borren registros.
| 2. La salida de inventario se liga a su venta por id (antes solo por el
|    folio en texto, que se reusó y confundía salidas viejas con ventas
|    nuevas).
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('folio_consecutivos')) {
            Schema::create('folio_consecutivos', function (Blueprint $table) {
                $table->id();
                $table->string('serie', 20);
                $table->unsignedSmallInteger('anio');
                $table->unsignedInteger('ultimo')->default(0);
                $table->timestamps();
                $table->unique(['serie', 'anio']);
            });
        }

        if (! Schema::hasColumn('inventory_movements', 'venta_id')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->foreignId('venta_id')->nullable()->after('reference')
                    ->constrained('ventas')->nullOnDelete();
            });
        }

        $this->ligarSalidasExistentes();
    }

    /**
     * Liga cada salida con su venta:
     *  1. Por id: si el renglón de venta que guardó (metadata.venta_item_id)
     *     todavía existe, es de esa venta.
     *  2. Si no, por folio con cuidado: la venta con ese folio debe haberse
     *     creado el mismo día o antes que la salida (una salida nace al
     *     registrar su venta) y vender ese mismo producto.
     *  3. Si nada cuadra, queda en null: es huérfana.
     */
    private function ligarSalidasExistentes(): void
    {
        $salidas = DB::table('inventory_movements')
            ->where('movement_type', 'salida')
            ->whereNull('venta_id')
            ->get(['id', 'item_id', 'item_type', 'reference', 'metadata', 'movement_date', 'created_at']);

        foreach ($salidas as $s) {
            $meta = json_decode((string) $s->metadata, true) ?: [];
            $ventaId = null;

            if (! empty($meta['venta_item_id'])) {
                $ventaId = DB::table('venta_items')->where('id', $meta['venta_item_id'])->value('venta_id');
            }

            if (! $ventaId && $s->reference) {
                $fechaSalida = substr((string) ($s->movement_date ?: $s->created_at), 0, 10);
                $venta = DB::table('ventas')->where('folio', $s->reference)->first(['id', 'created_at']);

                if ($venta && $fechaSalida !== '' && substr((string) $venta->created_at, 0, 10) <= $fechaSalida) {
                    $vendeEseProducto = $s->item_type !== 'producto' || DB::table('venta_items')
                        ->where('venta_id', $venta->id)
                        ->where(function ($q) use ($s) {
                            $q->where('producto_id', $s->item_id)
                                ->orWhereIn('paquete_id', DB::table('paquete_producto')->where('producto_id', $s->item_id)->select('paquete_id'));
                        })
                        ->exists();

                    if ($vendeEseProducto) {
                        $ventaId = $venta->id;
                    }
                }
            }

            if ($ventaId) {
                DB::table('inventory_movements')->where('id', $s->id)->update(['venta_id' => $ventaId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_movements', 'venta_id')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('venta_id');
            });
        }

        Schema::dropIfExists('folio_consecutivos');
    }
};
