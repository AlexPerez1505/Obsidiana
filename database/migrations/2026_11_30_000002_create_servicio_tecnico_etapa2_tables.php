<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Órdenes de servicio técnico, Etapa 2: presupuestos con versiones y
 * ampliaciones, la decisión del cliente, la reparación (trabajos,
 * refacciones usadas y espera de refacción) y la validación técnica con
 * criterios por tipo de equipo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presupuestos_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('folio', 30)->unique();          // ST-2026-0001-P1, ST-2026-0001-A1
            $table->string('tipo', 12)->default('base');    // base | ampliacion
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('sustituye_a_id')->nullable()->constrained('presupuestos_servicio')->nullOnDelete();
            // borrador | enviado | aprobado | rechazado | vencido | sustituido
            $table->string('estado', 12)->default('borrador')->index();
            $table->boolean('aplica_iva')->default(true);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('iva', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->date('vigencia_hasta')->nullable();
            $table->unsignedSmallInteger('plazo_dias')->nullable();
            $table->text('condiciones')->nullable();
            $table->text('nota_cliente')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('enviado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enviado_en')->nullable();
            $table->timestamp('decidido_en')->nullable();
            $table->timestamps();
        });

        Schema::create('presupuesto_servicio_conceptos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presupuesto_id')->constrained('presupuestos_servicio')->cascadeOnDelete();
            $table->string('categoria', 20); // refaccion | mano_obra | diagnostico | flete | otro
            $table->foreignId('refaccion_id')->nullable()->constrained('refacciones')->nullOnDelete();
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 14, 2)->default(0);
            // Interno: nunca sale al cliente (solo con st.ver_costos).
            $table->decimal('costo_unitario', 14, 2)->nullable();
            $table->decimal('importe', 14, 2)->default(0);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        // Quién decidió, cuándo, por qué canal y con qué evidencia. No se edita.
        Schema::create('presupuesto_decisiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presupuesto_id')->constrained('presupuestos_servicio')->cascadeOnDelete();
            $table->string('decision', 10); // aprobado | rechazado
            $table->text('motivo')->nullable();
            $table->string('canal', 20);    // portal | telefono | correo | whatsapp | presencial
            $table->string('nombre', 160);  // quien autorizó del lado del cliente
            $table->foreignId('capturado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('evidencia_path')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->decimal('total', 14, 2)->default(0); // lo que decidió, por si algo cambiara
            $table->timestamp('created_at')->nullable();
        });

        // Lo que se hizo en la reparación: trabajos y refacciones usadas.
        Schema::create('orden_servicio_trabajos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('tipo', 10); // trabajo | refaccion
            $table->string('descripcion', 500);
            $table->decimal('cantidad', 10, 2)->nullable();
            $table->foreignId('refaccion_id')->nullable()->constrained('refacciones')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('criterios_validacion', function (Blueprint $table) {
            $table->id();
            // Sin tipo = aplica a todos los equipos.
            $table->foreignId('equipment_type_id')->nullable()->constrained('equipment_types')->nullOnDelete();
            $table->string('criterio', 200);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('orden_servicio_validaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('resultado', 10); // aprobada | rechazada
            $table->text('observaciones')->nullable();
            $table->string('firma_path')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('orden_servicio_pruebas', function (Blueprint $table) {
            $table->foreignId('validacion_id')->nullable()->after('orden_servicio_id')
                ->constrained('orden_servicio_validaciones')->cascadeOnDelete();
        });

        Schema::table('orden_servicio_evidencias', function (Blueprint $table) {
            $table->string('momento', 10)->nullable()->after('etapa'); // antes | durante | despues
        });

        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->timestamp('reparacion_iniciada_en')->nullable()->after('diagnostico_publicado_en');
            $table->string('espera_motivo', 500)->nullable()->after('reparacion_iniciada_en');
            $table->date('espera_fecha_estimada')->nullable()->after('espera_motivo');
            $table->timestamp('validacion_solicitada_en')->nullable()->after('espera_fecha_estimada');
            $table->timestamp('validada_en')->nullable()->after('validacion_solicitada_en');
            $table->foreignId('validada_por')->nullable()->after('validada_en')->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('garantia_servicio_dias')->nullable()->after('validada_por');
            $table->boolean('sin_reparar')->default(false)->after('garantia_servicio_dias');
            $table->text('motivo_sin_reparar')->nullable()->after('sin_reparar');
            $table->text('condicion_devolucion')->nullable()->after('motivo_sin_reparar');
            $table->timestamp('lista_devolucion_en')->nullable()->after('condicion_devolucion');
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validada_por');
            $table->dropColumn(['reparacion_iniciada_en', 'espera_motivo', 'espera_fecha_estimada', 'validacion_solicitada_en', 'validada_en',
                'garantia_servicio_dias', 'sin_reparar', 'motivo_sin_reparar', 'condicion_devolucion', 'lista_devolucion_en']);
        });
        Schema::table('orden_servicio_evidencias', fn (Blueprint $t) => $t->dropColumn('momento'));
        Schema::table('orden_servicio_pruebas', fn (Blueprint $t) => $t->dropConstrainedForeignId('validacion_id'));
        Schema::dropIfExists('orden_servicio_validaciones');
        Schema::dropIfExists('criterios_validacion');
        Schema::dropIfExists('orden_servicio_trabajos');
        Schema::dropIfExists('presupuesto_decisiones');
        Schema::dropIfExists('presupuesto_servicio_conceptos');
        Schema::dropIfExists('presupuestos_servicio');
    }
};
