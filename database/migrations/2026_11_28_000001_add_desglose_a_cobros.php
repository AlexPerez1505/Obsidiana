<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Pago dividido: un mismo pago hecho con varias formas (ej. mitad en efectivo
 * y mitad por transferencia). El cobro sigue siendo uno solo, con un recibo;
 * aquí se guarda cuánto entró por cada forma. Null = una sola forma.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cobros', function (Blueprint $table) {
            if (! Schema::hasColumn('cobros', 'desglose')) {
                $table->json('desglose')->nullable()->after('referencia');
            }
        });

        Schema::table('cobro_solicitudes', function (Blueprint $table) {
            if (! Schema::hasColumn('cobro_solicitudes', 'desglose')) {
                $table->json('desglose')->nullable()->after('referencia');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cobros', fn (Blueprint $table) => $table->dropColumn('desglose'));
        Schema::table('cobro_solicitudes', fn (Blueprint $table) => $table->dropColumn('desglose'));
    }
};
