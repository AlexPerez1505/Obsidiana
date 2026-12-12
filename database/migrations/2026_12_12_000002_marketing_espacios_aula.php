<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Lo que faltaba para que los espacios trabajen como un aula:
| - portada con ilustración o foto, y código para unirse;
| - silenciar un espacio (por persona) y apagar los correos (Ajustes);
| - puntos y calificación, preguntas con respuesta;
| - borradores, publicaciones programadas y a quién se asignará.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mk_espacios', function (Blueprint $table) {
            $table->string('tema', 20)->nullable()->after('color');
            $table->string('portada')->nullable()->after('tema');
            $table->string('codigo', 12)->nullable()->unique()->after('portada');
            $table->boolean('codigo_activo')->default(true)->after('codigo');
        });

        Schema::table('mk_espacio_miembros', function (Blueprint $table) {
            $table->boolean('silenciado')->default(false)->after('rol');
        });

        Schema::table('mk_publicaciones', function (Blueprint $table) {
            $table->string('estado', 12)->default('publicada')->after('tipo'); // publicada | borrador | programada
            $table->dateTime('publicar_en')->nullable()->after('estado');
            $table->json('asignados')->nullable()->after('revisor_id'); // null = todos los miembros
            $table->unsignedSmallInteger('puntos')->nullable()->after('vence_en');
            $table->string('pregunta_tipo', 10)->nullable()->after('puntos'); // corta | opciones
            $table->json('opciones')->nullable()->after('pregunta_tipo');
            $table->boolean('ver_respuestas')->default(false)->after('opciones');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->decimal('calificacion', 6, 1)->nullable()->after('progress');
            $table->text('respuesta')->nullable()->after('calificacion');
        });

        Schema::create('mk_ajustes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('correo')->default(true);
            $table->timestamps();
        });

        // Cada espacio que ya existe recibe su código para unirse.
        foreach (DB::table('mk_espacios')->whereNull('codigo')->pluck('id') as $id) {
            do {
                $codigo = strtolower(substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 7));
            } while (DB::table('mk_espacios')->where('codigo', $codigo)->exists());
            DB::table('mk_espacios')->where('id', $id)->update(['codigo' => $codigo]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mk_ajustes');
        Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn(['calificacion', 'respuesta']));
        Schema::table('mk_publicaciones', fn (Blueprint $t) => $t->dropColumn(['estado', 'publicar_en', 'asignados', 'puntos', 'pregunta_tipo', 'opciones', 'ver_respuestas']));
        Schema::table('mk_espacio_miembros', fn (Blueprint $t) => $t->dropColumn('silenciado'));
        Schema::table('mk_espacios', function (Blueprint $t) {
            $t->dropUnique(['codigo']);
            $t->dropColumn(['tema', 'portada', 'codigo', 'codigo_activo']);
        });
    }
};
