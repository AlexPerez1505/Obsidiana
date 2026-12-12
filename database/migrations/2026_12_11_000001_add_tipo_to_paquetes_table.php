<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un paquete puede ser un "set" (cámara con cabezal, fuente con fibra) o un
 * "paquete" completo (torre: cámara, cabezal, fuente, fibra, grabador…).
 * Los que ya existen quedan como paquete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paquetes', function (Blueprint $table) {
            $table->string('tipo', 20)->default('paquete')->after('nombre')->index();
        });
    }

    public function down(): void
    {
        Schema::table('paquetes', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
