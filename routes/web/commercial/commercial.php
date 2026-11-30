<?php

use App\Http\Controllers\Commercial\CustomerController;
use App\Http\Controllers\Commercial\ImportacionClientesController;
use App\Http\Controllers\Commercial\SeguimientoController;
use App\Http\Controllers\CotizacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Gestión Comercial
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/gestion-comercial/clientes', [CustomerController::class, 'index'])
        ->middleware('can:clientes.ver')->name('commercial.clientes.index');

    Route::get('/gestion-comercial/clientes/registrar', [CustomerController::class, 'create'])
        ->middleware('can:clientes.crear')->name('commercial.clientes.create');

    Route::post('/gestion-comercial/clientes/registrar', [CustomerController::class, 'store'])
        ->middleware('can:clientes.crear')->name('commercial.clientes.store');

    // Municipios del estado elegido en la dirección (catálogo INEGI).
    Route::get('/gestion-comercial/clientes/municipios', [CustomerController::class, 'municipios'])
        ->middleware('can:clientes.ver')->name('commercial.clientes.municipios');

    // Importar clientes desde Excel (solo administradores). Va antes de {cliente}.
    Route::middleware('can:clientes.importar')->prefix('/gestion-comercial/clientes/importar')
        ->name('commercial.clientes.importar')->group(function () {
            Route::get('/', [ImportacionClientesController::class, 'create']);
            Route::post('/', [ImportacionClientesController::class, 'store'])->name('.store');
            Route::get('/plantilla.xlsx', [ImportacionClientesController::class, 'plantilla'])->name('.plantilla');
            Route::get('/{importacion}', [ImportacionClientesController::class, 'show'])->whereNumber('importacion')->name('.show');
            Route::post('/{importacion}/confirmar', [ImportacionClientesController::class, 'confirmar'])->whereNumber('importacion')->name('.confirmar');
            Route::get('/{importacion}/revisar.xlsx', [ImportacionClientesController::class, 'problemas'])->whereNumber('importacion')->name('.problemas');
            // Descartar una vista previa no borra clientes: es POST (los DELETE de clientes exigen clientes.eliminar).
            Route::post('/{importacion}/descartar', [ImportacionClientesController::class, 'destroy'])->whereNumber('importacion')->name('.descartar');
        });

    // Va antes de {cliente} para que "similar" no se tome como un id.
    Route::get('/gestion-comercial/clientes/similar', [CustomerController::class, 'similar'])
        ->middleware('can:clientes.ver')->name('commercial.clientes.similar');

    Route::get('/gestion-comercial/clientes/{cliente}', [CustomerController::class, 'show'])
        ->middleware('can:clientes.ver')->name('commercial.clientes.show');


    Route::get('/gestion-comercial/clientes/{cliente}/editar', [CustomerController::class, 'edit'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.edit');

    Route::put('/gestion-comercial/clientes/{cliente}', [CustomerController::class, 'update'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.update');

    // No se borra (tiene ventas/servicios ligados): solo se desactiva.
    Route::patch('/gestion-comercial/clientes/{cliente}/activo', [CustomerController::class, 'toggleActivo'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.toggleActivo');

    // Eliminar de verdad: solo si no tiene ventas/cotizaciones/servicios ligados.
    Route::delete('/gestion-comercial/clientes/{cliente}', [CustomerController::class, 'destroy'])
        ->middleware('can:clientes.eliminar')->name('commercial.clientes.destroy');

    // Borra al cliente con todo su historial: solo para depurar pruebas.
    Route::delete('/gestion-comercial/clientes/{cliente}/definitivo', [CustomerController::class, 'destroyDefinitivo'])
        ->middleware('can:clientes.eliminar_definitivo')->name('commercial.clientes.destroyDefinitivo');

    Route::post('/gestion-comercial/clientes/categorias', [CustomerController::class, 'storeCategory'])
        ->middleware('can:clientes.crear')->name('commercial.clientes.categories.store');

    // Seguimientos de clientes y prospectos (recordatorios)
    // Historial completo de seguimientos (modal de la lista de clientes).
    Route::get('/gestion-comercial/clientes/{cliente}/seguimientos', [SeguimientoController::class, 'historial'])
        ->middleware('can:clientes.ver')->name('commercial.clientes.seguimientos.historial');
    Route::post('/gestion-comercial/clientes/{cliente}/seguimientos', [SeguimientoController::class, 'store'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.seguimientos.store');
    Route::post('/gestion-comercial/clientes/{cliente}/seguimientos/{seguimiento}/hecho', [SeguimientoController::class, 'hecho'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.seguimientos.hecho');
    Route::post('/gestion-comercial/clientes/{cliente}/seguimientos/{seguimiento}/reprogramar', [SeguimientoController::class, 'reprogramar'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.seguimientos.reprogramar');
    Route::post('/gestion-comercial/clientes/{cliente}/seguimientos/{seguimiento}/reasignar', [SeguimientoController::class, 'reasignar'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.seguimientos.reasignar');
    Route::delete('/gestion-comercial/clientes/{cliente}/seguimientos/{seguimiento}', [SeguimientoController::class, 'destroy'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.seguimientos.destroy');
    Route::post('/gestion-comercial/clientes/{cliente}/convertir', [SeguimientoController::class, 'convertir'])
        ->middleware('can:clientes.editar')->name('commercial.clientes.convertir');

    // Rutas heredadas: el apartado de planes de pago ya no existe como modulo.
    Route::redirect('/gestion-comercial/planes-pago', '/gestion-comercial/cotizaciones');
    Route::redirect('/gestion-comercial/planes-pago/crear', '/gestion-comercial/cotizaciones/crear');
    Route::redirect('/gestion-comercial/planes-pago/{planPago}/editar', '/gestion-comercial/cotizaciones');

    // Cotizaciones
    // NOTA: el CRUD de cotizaciones vive en routes/web/cotizaciones.php.
    // Aqui solo quedan los endpoints que ese modulo no cubre.
    Route::get('/gestion-comercial/cotizaciones/buscar-cliente', [CotizacionController::class, 'buscarCliente'])
        ->name('commercial.cotizaciones.buscarCliente');

    Route::post('/gestion-comercial/cotizaciones/{cotizacion}/remision', [CotizacionController::class, 'convertirRemision'])
        ->middleware('can:cotizaciones.editar')->name('commercial.cotizaciones.remision');

    Route::post('/gestion-comercial/cotizaciones/plan-pagos/{planPago}/pagos', [CotizacionController::class, 'storePago'])
        ->middleware('can:cobranza.registrar')->name('commercial.cotizaciones.pagos.store');

    // Remisiones (cotizaciones convertidas en venta definitiva)
    Route::get('/gestion-comercial/remisiones', [CotizacionController::class, 'remisiones'])
        ->middleware('can:cotizaciones.ver')->name('commercial.remisiones.index');

    Route::get('/gestion-comercial/remisiones/{cotizacion}/pdf', [CotizacionController::class, 'descargarRemisionPdf'])
        ->middleware('can:cotizaciones.ver')->name('commercial.remisiones.pdf');

    // La pantalla vieja (de relleno) ahora lleva al módulo Marketing y promociones.
    Route::get('/gestion-comercial/promociones', fn () => redirect()->route('promociones.campanas.index'))
        ->name('commercial.promociones.index');
});
