<?php

use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\AgendaEventController;
use App\Http\Controllers\Admin\GuiaEntregaController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\MaterialRequestController;
use App\Http\Controllers\Admin\PaqueteriaController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\ViaticController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Panel de administración (solo admins)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'approved'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('/agenda/eventos', [AgendaController::class, 'store'])->name('agenda.events.store');
    Route::put('/agenda/eventos/{agendaEvent}', [AgendaController::class, 'update'])->name('agenda.events.update');
    Route::delete('/agenda/eventos/{agendaEvent}', [AgendaController::class, 'destroy'])->middleware('can:agenda.eliminar')->name('agenda.events.destroy');

    // Pantalla dedicada de captura; la lista principal es /agenda.
    Route::view('/agenda/crear', 'admin.agenda.create_date')->name('agenda.create');
    Route::post('/agenda', [AgendaEventController::class, 'store'])->name('agenda.store');
    Route::put('/agenda/{event}', [AgendaEventController::class, 'update'])->name('agenda.update');
    Route::delete('/agenda/{event}', [AgendaEventController::class, 'destroy'])->middleware('can:agenda.eliminar')->name('agenda.destroy');
    Route::get('/materiales', [MaterialRequestController::class, 'index'])->name('materials.index');
    Route::post('/materiales', [MaterialRequestController::class, 'store'])->name('materials.store');
    Route::get('/reportes', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/paqueteria', [PaqueteriaController::class, 'index'])->middleware('can:paqueteria.ver')->name('paqueteria.index');
    Route::post('/paqueteria', [PaqueteriaController::class, 'store'])->middleware('can:paqueteria.crear')->name('paqueteria.store');
    Route::get('/paqueteria/clientes', [PaqueteriaController::class, 'clientes'])->middleware('can:paqueteria.crear')->name('paqueteria.clientes');
    Route::get('/paqueteria/municipios', [PaqueteriaController::class, 'municipios'])->middleware('can:paqueteria.ver')->name('paqueteria.municipios');
    Route::get('/paqueteria/{paqueteriaEnvio}', [PaqueteriaController::class, 'show'])->middleware('can:paqueteria.ver')->name('paqueteria.show');
    Route::put('/paqueteria/{paqueteriaEnvio}', [PaqueteriaController::class, 'update'])->middleware('can:paqueteria.editar')->name('paqueteria.update');
    Route::delete('/paqueteria/{paqueteriaEnvio}', [PaqueteriaController::class, 'destroy'])->middleware('can:paqueteria.eliminar')->name('paqueteria.destroy');

    // Línea de tiempo de actividad de todos los usuarios
    Route::get('/actividad', [\App\Http\Controllers\Admin\ActividadController::class, 'index'])
        ->middleware('can:actividad.ver')
        ->name('actividad.index');
});

// Gestión de usuarios por permiso (no solo admin). Dar/quitar admin sigue siendo solo-admin (más abajo).
Route::middleware(['auth', 'verified', 'approved'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [UserController::class, 'index'])->middleware('can:usuarios.ver')->name('users.index');
    Route::post('/usuarios/perfil-rh', [UserController::class, 'updateHrProfile'])->middleware('can:usuarios.editar')->name('users.hrProfile.update');
    Route::post('/usuarios/{user}/aprobar', [UserController::class, 'approve'])->middleware('can:usuarios.aprobar')->name('users.approve');
    Route::post('/usuarios/{user}/banear', [UserController::class, 'ban'])->middleware('can:usuarios.aprobar')->name('users.ban');
    Route::post('/usuarios/{user}/desbanear', [UserController::class, 'unban'])->middleware('can:usuarios.aprobar')->name('users.unban');
    // Solo cuentas sin historial; lo revisa CuentasDeUsuario::rechazoAlEliminar.
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->middleware('can:usuarios.eliminar')->name('users.destroy');
    Route::put('/usuarios/{user}/cuenta', [UserController::class, 'actualizarCuenta'])->middleware('can:usuarios.editar')->name('users.cuenta');
    Route::get('/usuarios/{user}/permisos', [PermissionController::class, 'userPermissions'])->middleware('can:usuarios.editar')->name('users.permissions');
    Route::post('/usuarios/{user}/permisos', [PermissionController::class, 'updateUserPermissions'])->middleware('can:usuarios.editar')->name('users.permissions.update');
    Route::get('/usuarios/{user}/documentos/{documento}', [UserController::class, 'documento'])->middleware('can:usuarios.ver')->name('users.documento');
    Route::get('/usuarios/{user}', [UserController::class, 'show'])->middleware('can:usuarios.ver')->name('users.show');
});

Route::middleware(['auth', 'verified', 'approved', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Otorgar o quitar el rol de administrador: acción crítica, solo admins.
    Route::post('/usuarios/{user}/admin', [UserController::class, 'toggleAdmin'])->name('users.toggleAdmin');
    // NIP de aprobación (corregir etapas después de 72 h, eliminar, cancelar…): solo lo asigna un admin.
    Route::post('/usuarios/{user}/nip', [UserController::class, 'asignarNip'])->name('users.nip');
    Route::delete('/usuarios/{user}/nip', [UserController::class, 'quitarNip'])->name('users.nip.quitar');
    Route::post('/reportes', [ReportController::class, 'store'])->name('reports.store');
    Route::patch('/materiales/{materialRequest}/revision', [MaterialRequestController::class, 'review'])->name('materials.review');

    // Vehículos
    Route::get('/vehiculos', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::post('/vehiculos', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehiculos/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
    Route::get('/vehiculos/{vehicle}/editar', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('/vehiculos/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('/vehiculos/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
    Route::delete('/vehiculos/{vehicle}/eliminar-definitivo', [VehicleController::class, 'destroyDefinitivo'])->name('vehicles.destroyDefinitivo');

    Route::get('/viaticos', [ViaticController::class, 'index'])->withoutMiddleware('admin')->middleware('can:viaticos.ver')->name('viatics.index');
    Route::get('/viaticos/exportar-pdf', [ViaticController::class, 'exportPdf'])->withoutMiddleware('admin')->middleware('can:viaticos.ver')->name('viatics.export');
    // Municipios de un estado (INEGI) para el formulario de viaje.
    Route::get('/viaticos/municipios', [ViaticController::class, 'municipios'])->withoutMiddleware('admin')->middleware('can:viaticos.ver')->name('viatics.municipios');
    Route::get('/viaticos/crear', [ViaticController::class, 'create'])->withoutMiddleware('admin')->middleware('can:viaticos.crear')->name('viatics.create');
    Route::post('/viaticos', [ViaticController::class, 'store'])->withoutMiddleware('admin')->middleware('can:viaticos.crear')->name('viatics.store');
    Route::get('/viaticos/{viatic}/editar', [ViaticController::class, 'edit'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('viatics.edit');
    Route::patch('/viaticos/{viatic}', [ViaticController::class, 'update'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('viatics.update');
    Route::delete('/viaticos/{viatic}', [ViaticController::class, 'destroy'])->withoutMiddleware('admin')->middleware(['can:viaticos.ver', 'can:viaticos.eliminar'])->name('viatics.destroy');
    Route::get('/viaticos/{viatic}', [ViaticController::class, 'show'])->withoutMiddleware('admin')->middleware('can:viaticos.ver')->name('viatics.show');
    Route::post('/viaticos/{viatic}/gastos', [ViaticController::class, 'addExpense'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('viatics.expense');
    Route::patch('/viaticos/{viatic}/gastos/{expense}', [ViaticController::class, 'updateExpense'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('viatics.expense.update');
    Route::delete('/viaticos/{viatic}/gastos/{expense}', [ViaticController::class, 'destroyExpense'])->withoutMiddleware('admin')->middleware(['can:viaticos.ver', 'can:viaticos.eliminar'])->name('viatics.expense.destroy');

    Route::get('/entregas-guias', [GuiaEntregaController::class, 'index'])->withoutMiddleware('admin')->middleware('can:entregas_guias.ver')->name('guia_entregas.index');
    Route::get('/entregas-guias/crear', [GuiaEntregaController::class, 'create'])->withoutMiddleware('admin')->middleware('can:entregas_guias.crear')->name('guia_entregas.create');
    Route::get('/entregas-guias/buscar-series', [GuiaEntregaController::class, 'searchSeriales'])->withoutMiddleware('admin')->middleware('can:entregas_guias.ver')->name('guia_entregas.search_seriales');
    Route::post('/entregas-guias', [GuiaEntregaController::class, 'store'])->withoutMiddleware('admin')->middleware('can:entregas_guias.crear')->name('guia_entregas.store');
    Route::get('/entregas-guias/{guiaEntrega}', [GuiaEntregaController::class, 'show'])->withoutMiddleware('admin')->middleware('can:entregas_guias.ver')->name('guia_entregas.show');
    Route::get('/entregas-guias/{guiaEntrega}/editar', [GuiaEntregaController::class, 'edit'])->withoutMiddleware('admin')->middleware('can:entregas_guias.editar')->name('guia_entregas.edit');
    Route::put('/entregas-guias/{guiaEntrega}', [GuiaEntregaController::class, 'update'])->withoutMiddleware('admin')->middleware('can:entregas_guias.editar')->name('guia_entregas.update');
    Route::delete('/entregas-guias/{guiaEntrega}', [GuiaEntregaController::class, 'destroy'])->withoutMiddleware('admin')->middleware('can:entregas_guias.eliminar')->name('guia_entregas.destroy');

    Route::post('/viajes', [TripController::class, 'store'])->withoutMiddleware('admin')->middleware('can:viaticos.crear')->name('trips.store');
    Route::get('/viajes/{trip}', [TripController::class, 'show'])->withoutMiddleware('admin')->middleware('can:viaticos.ver')->name('trips.show');
    Route::post('/viajes/{trip}/gastos', [TripController::class, 'addExpense'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('trips.expense');
    Route::patch('/viajes/{trip}/gastos/{expense}', [TripController::class, 'updateExpense'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('trips.expense.update');
    Route::delete('/viajes/{trip}/gastos/{expense}', [TripController::class, 'destroyExpense'])->withoutMiddleware('admin')->middleware(['can:viaticos.ver', 'can:viaticos.eliminar'])->name('trips.expense.destroy');
    Route::post('/viajes/{trip}/finalizar', [TripController::class, 'finish'])->withoutMiddleware('admin')->middleware('can:viaticos.editar')->name('trips.finish');

    // Permisos
    Route::get('/permisos', [PermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permisos/crear', [PermissionController::class, 'create'])->name('permissions.create');
    Route::post('/permisos', [PermissionController::class, 'store'])->name('permissions.store');
    Route::get('/permisos/{permission}/editar', [PermissionController::class, 'edit'])->name('permissions.edit');
    Route::patch('/permisos/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
    Route::delete('/permisos/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
});
