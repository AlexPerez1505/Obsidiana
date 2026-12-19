<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lo que se lleva del avance de hoy (nota y fotos ya subidas) mientras no se
 * guarda en la bitácora: se va guardando solo y al volver a entrar aparece.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pieza_procesos', function (Blueprint $table) {
            $table->json('borrador_avance')->nullable()->after('trabajo_realizado');
        });
    }

    public function down(): void
    {
        Schema::table('pieza_procesos', function (Blueprint $table) {
            $table->dropColumn('borrador_avance');
        });
    }
};
