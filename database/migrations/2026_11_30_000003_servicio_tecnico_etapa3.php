<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Órdenes de servicio técnico, Etapa 3: devolución (en instalaciones con
 * acuse o por paquetería, con "enviado" aparte de "entregado") y el vínculo
 * con ventas y cobranza. La venta de un servicio lleva partidas de tipo
 * "servicio" y queda ligada a su orden (una sola venta por orden).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE venta_items MODIFY tipo_item ENUM('equipo','paquete','producto','servicio') NOT NULL DEFAULT 'equipo'");

        Schema::table('ventas', function (Blueprint $table) {
            // Único: reintentar o dar doble clic nunca genera dos ventas para la misma orden.
            $table->foreignId('orden_servicio_id')->nullable()->unique()->after('cotizacion_id')
                ->constrained('ordenes_servicio')->nullOnDelete();
        });

        Schema::table('ordenes_servicio', function (Blueprint $table) {
            // Cobranza
            $table->boolean('sin_cargos')->default(false)->after('lista_devolucion_en');
            $table->string('motivo_sin_cargos', 500)->nullable()->after('sin_cargos');
            $table->unsignedSmallInteger('credito_dias')->nullable()->after('motivo_sin_cargos');
            $table->date('vence_cobro')->nullable()->after('credito_dias');
            // Devolución
            $table->string('entrega_modalidad', 20)->nullable()->after('vence_cobro'); // instalaciones | paqueteria
            $table->string('paqueteria_salida', 80)->nullable()->after('entrega_modalidad');
            $table->string('guia_salida', 80)->nullable()->index()->after('paqueteria_salida');
            $table->timestamp('enviada_en')->nullable()->after('guia_salida');
            $table->string('comprobante_envio_path')->nullable()->after('enviada_en');
            $table->timestamp('entregada_en')->nullable()->after('comprobante_envio_path');
            $table->foreignId('entregada_por')->nullable()->after('entregada_en')->constrained('users')->nullOnDelete();
            $table->string('recibe_nombre', 160)->nullable()->after('entregada_por');
            $table->string('recibe_firma_path')->nullable()->after('recibe_nombre');
            $table->string('acuse_path')->nullable()->after('recibe_firma_path');
            $table->boolean('entregada_con_saldo')->default(false)->after('acuse_path');
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entregada_por');
            $table->dropIndex(['guia_salida']);
            $table->dropColumn(['sin_cargos', 'motivo_sin_cargos', 'credito_dias', 'vence_cobro', 'entrega_modalidad', 'paqueteria_salida', 'guia_salida',
                'enviada_en', 'comprobante_envio_path', 'entregada_en', 'recibe_nombre', 'recibe_firma_path', 'acuse_path', 'entregada_con_saldo']);
        });
        Schema::table('ventas', fn (Blueprint $t) => $t->dropConstrainedForeignId('orden_servicio_id'));
        DB::statement("ALTER TABLE venta_items MODIFY tipo_item ENUM('equipo','paquete','producto') NOT NULL DEFAULT 'equipo'");
    }
};
