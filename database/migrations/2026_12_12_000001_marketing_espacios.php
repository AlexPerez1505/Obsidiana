<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Espacios de trabajo de Marketing (al estilo de un aula): cada espacio
| (Redes, Diseño, Video, un congreso…) tiene su tablón de avisos, su
| trabajo ordenado por módulos, su gente y sus entregas.
|
| Una publicación de tipo «tarea» se asigna a varias personas: a cada una
| le nace su propia fila en `tasks` (su entrega), así Aprobación de flyers,
| Biblioteca y Calendario siguen funcionando igual que antes.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mk_espacios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion', 500)->nullable();
            $table->string('color', 9)->default('#2563eb');
            $table->boolean('archivado')->default(false);
            $table->boolean('es_general')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mk_espacio_miembros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('mk_espacios')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('rol', 12)->default('miembro'); // responsable | miembro
            $table->timestamps();
            $table->unique(['espacio_id', 'user_id']);
        });

        Schema::create('mk_modulos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('mk_espacios')->cascadeOnDelete();
            $table->string('nombre');
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('mk_publicaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('mk_espacios')->cascadeOnDelete();
            $table->foreignId('modulo_id')->nullable()->constrained('mk_modulos')->nullOnDelete();
            $table->string('tipo', 10); // tarea | material | aviso
            $table->string('titulo')->nullable();
            $table->text('instrucciones')->nullable();
            $table->json('adjuntos')->nullable();
            $table->dateTime('vence_en')->nullable();
            $table->string('categoria')->nullable();
            $table->json('plataformas')->nullable();
            $table->string('prioridad', 6)->default('media');
            $table->foreignId('revisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mk_comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publicacion_id')->nullable()->constrained('mk_publicaciones')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->cascadeOnDelete(); // privados de una entrega
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('texto');
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('espacio_id')->nullable()->after('id')->constrained('mk_espacios')->nullOnDelete();
            $table->foreignId('publicacion_id')->nullable()->after('espacio_id')->constrained('mk_publicaciones')->cascadeOnDelete();
            $table->dateTime('entregado_at')->nullable()->after('review_date');
            $table->json('entrega_archivos')->nullable()->after('delivery_link');
        });

        // Las tareas que ya había quedan en el espacio «General».
        if (DB::table('tasks')->exists()) {
            $id = DB::table('mk_espacios')->insertGetId([
                'nombre' => 'General', 'descripcion' => 'Tareas de marketing que ya existían.',
                'color' => '#2563eb', 'es_general' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('tasks')->update(['espacio_id' => $id]);

            $responsables = DB::table('tasks')->whereNotNull('created_by')->pluck('created_by')
                ->merge(DB::table('tasks')->whereNotNull('reviewer_id')->pluck('reviewer_id'))->unique();
            $miembros = DB::table('tasks')->pluck('user_id')->unique()->diff($responsables);
            $filas = $responsables->map(fn ($u) => ['rol' => 'responsable', 'user_id' => $u])
                ->merge($miembros->map(fn ($u) => ['rol' => 'miembro', 'user_id' => $u]))
                ->filter(fn ($f) => DB::table('users')->where('id', $f['user_id'])->exists())
                ->map(fn ($f) => $f + ['espacio_id' => $id, 'created_at' => now(), 'updated_at' => now()])
                ->values()->all();
            if ($filas) {
                DB::table('mk_espacio_miembros')->insert($filas);
            }
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('publicacion_id');
            $table->dropConstrainedForeignId('espacio_id');
            $table->dropColumn(['entregado_at', 'entrega_archivos']);
        });
        Schema::dropIfExists('mk_comentarios');
        Schema::dropIfExists('mk_publicaciones');
        Schema::dropIfExists('mk_modulos');
        Schema::dropIfExists('mk_espacio_miembros');
        Schema::dropIfExists('mk_espacios');
    }
};
