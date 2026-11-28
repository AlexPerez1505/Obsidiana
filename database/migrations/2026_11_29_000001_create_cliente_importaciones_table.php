<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bitácora de las importaciones de clientes desde Excel: quién, cuándo, qué
 * archivo y cuántos se crearon, omitieron o tuvieron error. También guarda el
 * análisis de la vista previa y el detalle para descargar el Excel de errores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente_importaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archivo_nombre');
            $table->string('archivo_path');
            // revisada: vista previa lista · importada: se guardó · fallida: no se guardó nada
            $table->string('estado', 20)->default('revisada')->index();
            $table->unsignedInteger('total_filas')->default(0);
            $table->unsignedInteger('creados')->default(0);
            $table->unsignedInteger('duplicados')->default(0);
            $table->unsignedInteger('errores')->default(0);
            $table->unsignedInteger('incompletos')->default(0);
            // Filas omitidas o con error: [{fila, id_origen, nombre, telefono, resultado, motivo}]
            $table->json('detalle')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('importada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_importaciones');
    }
};
