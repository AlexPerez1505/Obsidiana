<?php

use App\Http\Controllers\ServicioTecnico\DevolucionController;
use App\Http\Controllers\ServicioTecnico\OrdenServicioController;
use App\Http\Controllers\ServicioTecnico\PresupuestoServicioController;
use App\Http\Controllers\ServicioTecnico\ReparacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Órdenes de servicio técnico (ST-AAAA-0000)
|--------------------------------------------------------------------------
| Cada acción pide su permiso st.* y, además, el controlador revisa que la
| orden sea visible para el usuario y que el estado permita la acción.
*/
Route::middleware(['auth', 'verified', 'approved'])->prefix('servicio-tecnico')->name('st.')->group(function () {
    Route::get('/', [OrdenServicioController::class, 'index'])->middleware('can:st.ver')->name('index');
    Route::get('/mis-ordenes', [OrdenServicioController::class, 'misOrdenes'])->middleware('can:st.diagnosticar')->name('mis');

    Route::middleware('can:st.recibir')->group(function () {
        Route::get('/recibir', [OrdenServicioController::class, 'create'])->name('create');
        Route::post('/recibir', [OrdenServicioController::class, 'store'])->name('store');
        Route::get('/clientes', [OrdenServicioController::class, 'clientes'])->name('clientes');
        Route::get('/clientes/{cliente}/expediente', [OrdenServicioController::class, 'expediente'])->whereNumber('cliente')->name('expediente');
    });

    Route::get('/evidencias/{evidencia}', [OrdenServicioController::class, 'evidencia'])->middleware('can:st.ver')->whereNumber('evidencia')->name('evidencias.show');
    Route::patch('/evidencias/{evidencia}', [OrdenServicioController::class, 'visibilidad'])->middleware('can:st.ver')->whereNumber('evidencia')->name('evidencias.visibilidad');
    Route::delete('/evidencias/{evidencia}', [OrdenServicioController::class, 'eliminarEvidencia'])->middleware('can:st.ver')->whereNumber('evidencia')->name('evidencias.destroy');

    Route::prefix('/{orden}')->whereNumber('orden')->group(function () {
        Route::get('/', [OrdenServicioController::class, 'show'])->middleware('can:st.ver')->name('show');
        Route::get('/editar', [OrdenServicioController::class, 'edit'])->middleware('can:st.recibir')->name('edit');
        Route::put('/editar', [OrdenServicioController::class, 'update'])->middleware('can:st.recibir')->name('update');
        Route::get('/comprobante.pdf', [OrdenServicioController::class, 'comprobante'])->middleware('can:st.ver')->name('comprobante');
        Route::post('/asignar', [OrdenServicioController::class, 'asignar'])->middleware('can:st.asignar')->name('asignar');
        Route::post('/diagnostico/iniciar', [OrdenServicioController::class, 'iniciarDiagnostico'])->middleware('can:st.diagnosticar')->name('diagnostico.iniciar');
        Route::put('/diagnostico', [OrdenServicioController::class, 'guardarDiagnostico'])->middleware('can:st.diagnosticar')->name('diagnostico.guardar');
        Route::post('/diagnostico/publicar', [OrdenServicioController::class, 'publicarDiagnostico'])->middleware('can:st.diagnosticar')->name('diagnostico.publicar');
        Route::post('/evidencias', [OrdenServicioController::class, 'subirEvidencias'])->middleware('can:st.ver')->name('evidencias.store');
        Route::post('/cancelar', [OrdenServicioController::class, 'cancelar'])->middleware('can:st.cancelar')->name('cancelar');

        // Presupuestos (base y trabajo adicional)
        Route::post('/presupuestos', [PresupuestoServicioController::class, 'store'])->middleware('can:st.presupuestar')->name('presupuestos.store');
        Route::put('/presupuestos/{presupuesto}', [PresupuestoServicioController::class, 'update'])->middleware('can:st.presupuestar')->whereNumber('presupuesto')->name('presupuestos.update');
        Route::post('/presupuestos/{presupuesto}/enviar', [PresupuestoServicioController::class, 'enviar'])->middleware('can:st.presupuestar')->whereNumber('presupuesto')->name('presupuestos.enviar');
        Route::post('/presupuestos/{presupuesto}/editar', [PresupuestoServicioController::class, 'reabrir'])->middleware('can:st.presupuestar')->whereNumber('presupuesto')->name('presupuestos.reabrir');
        Route::post('/presupuestos/{presupuesto}/descartar', [PresupuestoServicioController::class, 'descartar'])->middleware('can:st.presupuestar')->whereNumber('presupuesto')->name('presupuestos.descartar');
        Route::post('/presupuestos/{presupuesto}/decision', [PresupuestoServicioController::class, 'decision'])->middleware('can:st.registrar_decision')->whereNumber('presupuesto')->name('presupuestos.decision');
        Route::post('/presupuestos/{presupuesto}/cambiar-decision', [PresupuestoServicioController::class, 'cambiarDecision'])->middleware('can:st.registrar_decision')->whereNumber('presupuesto')->name('presupuestos.cambiar_decision');
        Route::get('/presupuestos/{presupuesto}/pdf', [PresupuestoServicioController::class, 'pdf'])->middleware('can:st.ver')->whereNumber('presupuesto')->name('presupuestos.pdf');
        Route::get('/decisiones/{decision}/evidencia', [PresupuestoServicioController::class, 'evidencia'])->middleware('can:st.ver')->whereNumber('decision')->name('decisiones.evidencia');

        // Reparación y validación
        Route::post('/reparacion/iniciar', [ReparacionController::class, 'iniciar'])->middleware('can:st.diagnosticar')->name('reparacion.iniciar');
        Route::post('/trabajos', [ReparacionController::class, 'trabajo'])->middleware('can:st.diagnosticar')->name('trabajos.store');
        Route::post('/trabajos/{trabajo}/quitar', [ReparacionController::class, 'quitarTrabajo'])->middleware('can:st.diagnosticar')->whereNumber('trabajo')->name('trabajos.quitar');
        Route::post('/espera', [ReparacionController::class, 'esperar'])->middleware('can:st.diagnosticar')->name('espera');
        Route::post('/reanudar', [ReparacionController::class, 'reanudar'])->middleware('can:st.diagnosticar')->name('reanudar');
        Route::post('/validacion/solicitar', [ReparacionController::class, 'aValidacion'])->middleware('can:st.diagnosticar')->name('validacion.solicitar');
        Route::post('/validacion', [ReparacionController::class, 'validar'])->middleware('can:st.validar')->name('validacion.store');
        Route::get('/reporte.pdf', [ReparacionController::class, 'reporte'])->middleware('can:st.ver')->name('reporte');
        Route::get('/validaciones/{validacion}/firma', [ReparacionController::class, 'firma'])->middleware('can:st.ver')->whereNumber('validacion')->name('validaciones.firma');

        // Venta, cobranza y devolución
        Route::post('/venta', [DevolucionController::class, 'venta'])->middleware('can:st.vender')->name('venta');
        Route::post('/sin-cargos', [DevolucionController::class, 'sinCargos'])->middleware('can:st.vender')->name('sin_cargos');
        Route::post('/entregar', [DevolucionController::class, 'entregar'])->middleware('can:st.devolver')->name('entregar');
        Route::post('/confirmar-entrega', [DevolucionController::class, 'confirmar'])->middleware('can:st.devolver')->name('confirmar_entrega');
        Route::get('/devolucion/{cual}', [DevolucionController::class, 'archivo'])->middleware('can:st.ver')->whereIn('cual', ['comprobante', 'acuse', 'firma'])->name('devolucion.archivo');
    });
});

// Cola de validación técnica y criterios de aceptación por tipo de equipo.
Route::middleware(['auth', 'verified', 'approved', 'can:st.validar'])->prefix('servicio-tecnico')->name('st.')->group(function () {
    Route::get('/validacion', [ReparacionController::class, 'cola'])->name('validacion.cola');
    Route::get('/criterios', [ReparacionController::class, 'criterios'])->name('criterios.index');
    Route::post('/criterios', [ReparacionController::class, 'guardarCriterio'])->name('criterios.store');
    Route::post('/criterios/{criterio}/activo', [ReparacionController::class, 'alternarCriterio'])->whereNumber('criterio')->name('criterios.activo');
});
