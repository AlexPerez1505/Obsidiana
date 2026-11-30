<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Órdenes de servicio técnico, Etapa 1: expediente del equipo del cliente,
 * contactos autorizados, la orden (recepción → asignación → diagnóstico),
 * su evidencia, el historial de asignaciones, las pruebas y la bitácora.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Personas del cliente que pueden decidir y recibir avisos.
        Schema::create('cliente_contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('nombre', 160);
            $table->string('puesto', 120)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('correo', 160)->nullable();
            $table->boolean('autoriza')->default(true);
            $table->boolean('recibe_avisos')->default(true);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Expediente: los equipos del cliente que han pasado por el taller.
        Schema::create('equipos_cliente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('equipment_type_id')->nullable()->constrained('equipment_types')->nullOnDelete();
            $table->string('tipo', 120);
            $table->string('marca', 120)->nullable();
            $table->string('modelo', 120)->nullable();
            $table->string('serie', 120)->nullable()->index();
            $table->string('inventario_cliente', 120)->nullable();
            // Si MediBuy lo vendió: su póliza (por número de serie).
            $table->foreignId('garantia_id')->nullable()->constrained('garantias')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'serie']);
        });

        Schema::create('ordenes_servicio', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->uuid('public_token')->unique();
            $table->foreignId('customer_id')->constrained('clientes');
            $table->foreignId('contacto_id')->nullable()->constrained('cliente_contactos')->nullOnDelete();
            $table->foreignId('equipo_cliente_id')->constrained('equipos_cliente');

            $table->string('estado', 30)->default('recibida')->index();
            $table->string('estado_entrega', 20)->default('pendiente');
            $table->foreignId('ingeniero_id')->nullable()->constrained('users')->nullOnDelete();

            // Recepción
            $table->foreignId('recibida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recibida_en')->nullable();
            $table->string('llegada', 20)->default('instalaciones'); // instalaciones | paqueteria
            $table->string('paqueteria_entrada', 80)->nullable();
            $table->string('guia_entrada', 80)->nullable()->index();
            $table->text('falla_reportada');
            $table->text('condicion_fisica')->nullable();
            $table->json('accesorios')->nullable();
            $table->boolean('acepta_cargo_diagnostico')->default(false);
            $table->decimal('cargo_diagnostico', 12, 2)->nullable();

            // Diagnóstico: lo interno y lo que se le publica al cliente van aparte.
            $table->text('falla_confirmada')->nullable();
            $table->text('diagnostico_cliente')->nullable();
            $table->text('trabajo_sugerido')->nullable();
            $table->json('refacciones_necesarias')->nullable();
            $table->text('notas_internas')->nullable();
            $table->timestamp('diagnostico_iniciado_en')->nullable();
            $table->timestamp('diagnostico_publicado_en')->nullable();

            $table->string('siguiente_paso', 255)->nullable();
            $table->timestamp('actualizada_cliente_en')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->timestamps();
        });

        Schema::create('orden_servicio_evidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('etapa', 30); // recepcion | diagnostico | ...
            $table->string('path');
            $table->string('nombre')->nullable();
            $table->string('mime', 80)->nullable();
            $table->boolean('publica')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('orden_servicio_asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('ingeniero_id')->constrained('users');
            $table->foreignId('anterior_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asignada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nota', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('orden_servicio_pruebas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('etapa', 20)->default('diagnostico'); // diagnostico | validacion
            $table->string('prueba', 200);
            $table->string('resultado', 10); // ok | falla | na
            $table->string('observacion', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Bitácora: todo cambio de estado, asignación, publicación y edición.
        Schema::create('orden_servicio_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('de_estado', 30)->nullable();
            $table->string('a_estado', 30)->nullable();
            $table->text('descripcion');
            // Visible en la línea de tiempo del cliente.
            $table->boolean('publico')->default(false);
            $table->json('datos')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_servicio_eventos');
        Schema::dropIfExists('orden_servicio_pruebas');
        Schema::dropIfExists('orden_servicio_asignaciones');
        Schema::dropIfExists('orden_servicio_evidencias');
        Schema::dropIfExists('ordenes_servicio');
        Schema::dropIfExists('equipos_cliente');
        Schema::dropIfExists('cliente_contactos');
    }
};
