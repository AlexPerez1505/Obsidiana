<?php

use App\Http\Controllers\Marketing\EspacioController;
use App\Http\Controllers\Marketing\GuiaDeMarcaController;
use App\Http\Controllers\Marketing\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Gestión de Marketing
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'approved', 'can:marketing.ver'])->group(function () {
    Route::get('/marketing/tareas', [TaskController::class, 'index'])
        ->name('marketing.tareas.index');

    Route::get('/marketing/tareas/crear', [TaskController::class, 'create'])
        ->middleware('can:marketing.editar')->name('marketing.tareas.create');

    Route::post('/marketing/tareas', [TaskController::class, 'store'])
        ->middleware('can:marketing.editar')->name('marketing.tareas.store');

    Route::put('/marketing/tareas/{task}', [TaskController::class, 'update'])
        ->middleware('can:marketing.editar')->name('marketing.tareas.update');

    Route::delete('/marketing/tareas/{task}', [TaskController::class, 'destroy'])
        ->middleware('can:marketing.eliminar')->name('marketing.tareas.destroy');

    Route::put('/marketing/tareas/{task}/aprobar', [TaskController::class, 'aprobar'])
        ->middleware('can:marketing.aprobar')->name('marketing.tareas.aprobar');

    Route::put('/marketing/tareas/{task}/devolver', [TaskController::class, 'devolver'])
        ->middleware('can:marketing.aprobar')->name('marketing.tareas.devolver');

    Route::put('/marketing/tareas/{task}/enviar-revision', [TaskController::class, 'enviarRevision'])
        ->middleware('can:marketing.editar')->name('marketing.tareas.enviar_revision');

    Route::post('/marketing/tareas/preview-link', [TaskController::class, 'previewLink'])
        ->middleware('can:marketing.editar')->name('marketing.tareas.preview_link');

    Route::get('/marketing/aprobacion-flyers', [TaskController::class, 'aprobacionFlyers'])
        ->middleware('can:marketing.aprobar')->name('marketing.aprobacion_flyers.index');

    Route::get('/marketing/agenda', [TaskController::class, 'agenda'])
        ->name('marketing.agenda.index');

    Route::get('/marketing/calendario', function () {
        return view('structure.gestion_marketing.calendario.calendario');
    })->name('marketing.calendario.index');

    Route::get('/marketing/biblioteca-catalogo', [TaskController::class, 'bibliotecaCatalogo'])
        ->name('marketing.biblioteca_catalogo.index');

    Route::get('/marketing/biblioteca-catalogo/flyer/{task}/descargar', [TaskController::class, 'descargarFlyer'])
        ->name('marketing.biblioteca_catalogo.descargar_flyer');

    Route::get('/marketing/guia-de-marca', [GuiaDeMarcaController::class, 'index'])
        ->name('marketing.guia_de_marca.index');

    Route::get('/marketing/guia-de-marca/crear', [GuiaDeMarcaController::class, 'create'])
        ->middleware('can:marketing.editar')->name('marketing.guia_de_marca.create');

    Route::post('/marketing/guia-de-marca', [GuiaDeMarcaController::class, 'update'])
        ->middleware('can:marketing.editar')->name('marketing.guia_de_marca.update');

    Route::get('/gestion-marketing/inicio', [TaskController::class, 'inicio'])
        ->name('marketing.inicio');

});

// Espacios de trabajo: entra cualquiera que esté en un espacio (aunque no
// tenga «Entrar a Marketing»); el controlador revisa quién ve y quién gestiona.
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::prefix('marketing/espacios')->name('marketing.espacios.')->controller(EspacioController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('can:marketing.editar')->name('store');
        Route::post('/unirse', 'unirse')->name('unirse');
        Route::put('/ajustes', 'ajustes')->name('ajustes');
        Route::get('/{espacio}', 'show')->name('show');
        Route::get('/{espacio}/mi-trabajo', 'trabajoDe')->name('mitrabajo');
        Route::get('/{espacio}/personas/{persona}/trabajo', 'trabajoDe')->name('trabajo');
        Route::delete('/{espacio}/personas/{persona}', 'quitarPersona')->name('personas.quitar');
        Route::post('/{espacio}/silenciar', 'silenciar')->name('silenciar');
        Route::get('/{espacio}/reutilizar', 'reutilizar')->name('reutilizar');
        Route::put('/{espacio}', 'update')->name('update');
        Route::put('/{espacio}/personas', 'personas')->name('personas');
        Route::post('/{espacio}/archivar', 'archivar')->name('archivar');

        Route::post('/{espacio}/modulos', 'crearModulo')->name('modulos.store');
        Route::put('/{espacio}/modulos/{modulo}', 'editarModulo')->name('modulos.update');
        Route::delete('/{espacio}/modulos/{modulo}', 'borrarModulo')->name('modulos.destroy');

        Route::get('/{espacio}/publicar', 'nueva')->name('nueva');
        Route::post('/{espacio}/publicar', 'publicar')->name('publicar');
        Route::get('/{espacio}/p/{publicacion}', 'publicacion')->name('publicacion');
        Route::get('/{espacio}/p/{publicacion}/editar', 'editar')->name('editar');
        Route::put('/{espacio}/p/{publicacion}', 'actualizar')->name('actualizar');
        Route::delete('/{espacio}/p/{publicacion}', 'borrar')->name('borrar');
        Route::post('/{espacio}/p/{publicacion}/publicar-ahora', 'publicarAhora')->name('publicarAhora');
        Route::post('/{espacio}/p/{publicacion}/comentarios', 'comentar')->name('comentar');

        Route::post('/entregas/{task}/adjuntar', 'adjuntar')->name('entregas.adjuntar');
        Route::delete('/entregas/{task}/archivos/{indice}', 'quitarArchivo')->whereNumber('indice')->name('entregas.quitar');
        Route::post('/entregas/{task}/entregar', 'entregar')->name('entregas.entregar');
        Route::post('/entregas/{task}/anular', 'anular')->name('entregas.anular');
        Route::post('/entregas/{task}/aprobar', 'aprobar')->name('entregas.aprobar');
        Route::post('/entregas/{task}/calificar', 'calificar')->name('entregas.calificar');
        Route::post('/entregas/{task}/responder', 'responder')->name('entregas.responder');
        Route::post('/entregas/{task}/devolver', 'devolver')->name('entregas.devolver');
        Route::post('/entregas/{task}/comentarios', 'comentarEntrega')->name('entregas.comentar');
    });
});
