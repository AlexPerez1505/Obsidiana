<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refacciones que el ingeniero toma sin esperar autorización:
 * - del inventario (se descuenta al momento),
 * - fuera de inventario (ya la tiene a la mano),
 * - para comprar (queda en la lista de por comprar hasta que llega).
 * En Servicio técnico van en orden_servicio_trabajos; en Procesos, en su tabla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orden_servicio_trabajos', function (Blueprint $table) {
            $table->string('origen', 12)->nullable()->after('refaccion_id');
            $table->timestamp('llego_en')->nullable()->after('origen');
        });

        Schema::create('pieza_proceso_refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pieza_proceso_id')->constrained('pieza_procesos')->cascadeOnDelete();
            $table->foreignId('refaccion_id')->nullable()->constrained('refacciones')->nullOnDelete();
            $table->string('descripcion', 500);
            $table->unsignedInteger('cantidad')->default(1);
            $table->string('origen', 12);
            $table->timestamp('llego_en')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieza_proceso_refacciones');
        Schema::table('orden_servicio_trabajos', function (Blueprint $table) {
            $table->dropColumn(['origen', 'llego_en']);
        });
    }
};
