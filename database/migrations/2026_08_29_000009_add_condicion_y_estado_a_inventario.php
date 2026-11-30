<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Equipo nuevo y equipo usado no se reciben igual.
 *
 * El usado necesita dejar por escrito en qué estado llegó, y cada pieza
 * física necesita su propia etiqueta para poder seguirla por los procesos
 * (revisión, hojalatería, mantenimiento) antes de poder venderse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_movements', 'condicion')) {
                $table->enum('condicion', ['nuevo', 'usado'])->default('nuevo')->after('item_name');
            }
            // Respuestas del checklist de recepción; solo se llena en usados.
            if (! Schema::hasColumn('inventory_movements', 'checklist_recepcion')) {
                $table->json('checklist_recepcion')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('inventory_movements', 'estado_general')) {
                $table->string('estado_general', 20)->nullable()->after('checklist_recepcion');
            }
        });

        // En bases nuevas producto_seriales todavía no existe (se crea en
        // 2026_08_31_000004 con estas columnas ya incluidas).
        if (Schema::hasTable('producto_seriales')) {
            Schema::table('producto_seriales', function (Blueprint $table) {
                // Etiqueta interna: es lo que va impreso en el QR pegado a la
                // pieza. Va aparte del número de serie del fabricante, que
                // puede no existir (accesorios) o venir repetido.
                if (! Schema::hasColumn('producto_seriales', 'codigo')) {
                    $table->string('codigo', 30)->nullable()->unique()->after('producto_id');
                }
                if (! Schema::hasColumn('producto_seriales', 'condicion')) {
                    $table->enum('condicion', ['nuevo', 'usado'])->default('nuevo')->after('no_serie');
                }
                if (! Schema::hasColumn('producto_seriales', 'estado')) {
                    $table->string('estado', 20)->default('disponible')->after('condicion');
                    $table->index('estado');
                }
            });

            // Lo que ya estaba registrado se toma como nuevo y disponible: es
            // como se venía comportando hasta hoy.
            DB::table('producto_seriales')->whereNull('codigo')->orderBy('id')->each(function ($fila) {
                DB::table('producto_seriales')->where('id', $fila->id)->update([
                    'codigo' => 'MB-'.str_pad((string) $fila->id, 6, '0', STR_PAD_LEFT),
                    'estado' => $fila->vendido ? 'vendido' : 'disponible',
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn(['condicion', 'checklist_recepcion', 'estado_general']);
        });

        if (Schema::hasTable('producto_seriales')) {
            Schema::table('producto_seriales', function (Blueprint $table) {
                $table->dropIndex(['estado']);
                $table->dropUnique(['codigo']);
                $table->dropColumn(['codigo', 'condicion', 'estado']);
            });
        }
    }
};
