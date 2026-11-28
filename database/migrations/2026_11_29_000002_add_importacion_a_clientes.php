<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clientes que llegan de un Excel: el ID que tenían en el sistema anterior
 * (para no importarlos dos veces) y de qué importación salieron (para no
 * contarlos como "nuevos este mes"). Los comentarios pasan a texto largo
 * porque los del sistema anterior pasan de 255 caracteres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('legacy_id', 64)->nullable()->unique()->after('id');
            $table->foreignId('importacion_id')->nullable()->after('asesor_id')
                ->constrained('cliente_importaciones')->nullOnDelete();
            $table->text('comentarios')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('importacion_id');
            $table->dropUnique(['legacy_id']);
            $table->dropColumn('legacy_id');
        });
    }
};
