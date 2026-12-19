<?php

use App\Http\Controllers\EtapaSalidaController;
use App\Http\Controllers\Inventory\ComponenteController;
use App\Http\Controllers\Inventory\FichaTecnicaController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\OrdenSalidaController;
use App\Http\Controllers\PaqueteController;
use App\Http\Controllers\ProcesoController;
use App\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Gestión de Inventario
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/gestion-inventario/entrada-salida', [InventoryMovementController::class, 'index'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.index');
    // Buscador rápido: piezas por etiqueta, serie o equipo (vendidas también).
    Route::get('/gestion-inventario/entrada-salida/buscar', [InventoryMovementController::class, 'buscar'])
        ->middleware(['can:inventario.ver', 'throttle:240,1'])->name('inventory.movimientos.buscar');
    // Status rápido del equipo con la pistola o la cámara.
    Route::post('/gestion-inventario/entrada-salida/estatus', [InventoryMovementController::class, 'estatus'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.estatus');
    Route::get('/gestion-inventario/entrada-salida/crear', [InventoryMovementController::class, 'create'])
        ->middleware('can:inventario.registrar')->name('inventory.movimientos.create');
    Route::post('/gestion-inventario/entrada-salida', [InventoryMovementController::class, 'store'])
        ->middleware('can:inventario.registrar')->name('inventory.movimientos.store');
    Route::post('/gestion-inventario/entrada-salida/video-chunk', [InventoryMovementController::class, 'subirVideoChunk'])
        ->middleware('can:inventario.registrar')->name('inventory.movimientos.videoChunk');
    Route::post('/gestion-inventario/entrada-salida/foto-chunk', [InventoryMovementController::class, 'subirFotoChunk'])
        ->middleware('can:inventario.registrar')->name('inventory.movimientos.fotoChunk');

    // Componentes de una pieza (set completo o partes que llegan después).
    Route::get('/gestion-inventario/piezas/{pieza}/componentes', [ComponenteController::class, 'index'])
        ->middleware('can:inventario.ver')->name('inventory.componentes.index');
    Route::post('/gestion-inventario/piezas/{pieza}/componentes', [ComponenteController::class, 'store'])
        ->middleware('can:inventario.registrar')->name('inventory.componentes.store');
    Route::put('/gestion-inventario/componentes/{componente}', [ComponenteController::class, 'update'])
        ->middleware('can:inventario.registrar')->name('inventory.componentes.update');
    Route::delete('/gestion-inventario/componentes/{componente}', [ComponenteController::class, 'destroy'])
        ->middleware('can:inventario.ver')->name('inventory.componentes.destroy');
    Route::get('/gestion-inventario/entrada-salida/checklist-ia', [InventoryMovementController::class, 'checklistIa'])
        ->middleware('can:inventario.registrar')->name('inventory.movimientos.checklistIa');

    // En qué va la salida: para quien vendió, los admins y almacén (lo revisa el controlador).
    Route::get('/salidas/{orden}/seguimiento', [EtapaSalidaController::class, 'seguimiento'])->name('salidas.seguimiento');
    Route::get('/salidas/{orden}/expediente', [EtapaSalidaController::class, 'expediente'])->name('salidas.expediente');

    /*
    | Órdenes de salida: lo que almacén prepara, emplaya y firma cuando
    | se vende. Nacen solas al registrar la venta.
    */
    Route::middleware('can:salidas.ver')->prefix('/gestion-inventario/ordenes-salida')->name('inventory.salidas.')->group(function () {
        Route::get('/', [OrdenSalidaController::class, 'index'])->name('index');
        Route::get('/{orden}', [OrdenSalidaController::class, 'show'])->name('show');
        Route::get('/{orden}/pdf', [OrdenSalidaController::class, 'pdf'])->name('pdf');
        // Cotejo: lo vendido contra lo que sale, para revisar antes de firmar.
        Route::get('/{orden}/cotejo', [OrdenSalidaController::class, 'cotejo'])->name('cotejo');
        // Quitar evidencia: quien la subió o quien prepara salidas (lo revisa el controlador).
        Route::delete('/{orden}/evidencias/{evidencia}', [OrdenSalidaController::class, 'borrarEvidencia'])->middleware('can:salidas.eliminar')->name('evidencias.destroy');

        // Quién prepara: le llega el aviso por correo y en la campana.
        Route::post('/{orden}/asignar', [OrdenSalidaController::class, 'asignar'])
            ->middleware('can:salidas.asignar')->name('asignar');
        // Quién prepara cada equipo de la orden (no solo la orden completa).
        Route::post('/partidas/{item}/asignar', [OrdenSalidaController::class, 'asignarItem'])
            ->middleware('can:salidas.asignar')->name('items.asignar');

        // Etapas: Ingeniería → Empaque → Entrega, cada una con su responsable.
        // Quién puede trabajar cada etapa lo revisa EtapasDeSalida (asignado, admin o quien asigna).
        Route::post('/{orden}/etapas/asignar', [EtapaSalidaController::class, 'asignar'])
            ->middleware('can:salidas.asignar')->name('etapas.asignar');
        Route::get('/{orden}/etapas/{etapa}', [EtapaSalidaController::class, 'show'])->name('etapas.show');
        Route::get('/{orden}/etapas/{etapa}/checklist-ia', [EtapaSalidaController::class, 'checklistIa'])->name('etapas.checklistIa');
        Route::post('/{orden}/etapas/{etapa}', [EtapaSalidaController::class, 'guardar'])->name('etapas.guardar');
        Route::post('/{orden}/etapas/{etapa}/desbloquear', [EtapaSalidaController::class, 'desbloquear'])->name('etapas.desbloquear');

        Route::middleware('can:salidas.preparar')->group(function () {
            Route::post('/{orden}/partidas/{item}', [OrdenSalidaController::class, 'item'])->name('item');
            Route::post('/{orden}/notas', [OrdenSalidaController::class, 'notas'])->name('notas');
            // Cierra la preparación: queda lista, esperando firma.
            Route::post('/{orden}/preparada', [OrdenSalidaController::class, 'preparada'])->name('preparada');
            Route::post('/{orden}/entregar', [OrdenSalidaController::class, 'entregar'])->name('entregar');
            // Evidencia: una foto por petición (sin tope de cuántas) y el video por pedazos.
            Route::post('/{orden}/evidencias/foto', [OrdenSalidaController::class, 'evidenciaFoto'])->name('evidencias.foto');
            Route::post('/{orden}/evidencias/foto-chunk', [OrdenSalidaController::class, 'evidenciaFotoChunk'])->name('evidencias.fotoChunk');
            Route::post('/{orden}/evidencias/video-chunk', [OrdenSalidaController::class, 'evidenciaVideo'])->name('evidencias.videoChunk');
        });
    });
    /*
    | Procesos: las colas de hojalatería, mantenimiento y limpieza.
    */
    Route::get('/gestion-inventario/procesos', [ProcesoController::class, 'index'])
        ->middleware('can:procesos.ver')->name('inventory.procesos.index');
    Route::get('/gestion-inventario/procesos/{paso}', [ProcesoController::class, 'show'])
        ->middleware('can:procesos.ver')->name('inventory.procesos.show');
    Route::post('/gestion-inventario/procesos/{paso}/iniciar', [ProcesoController::class, 'iniciar'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.iniciar');
    Route::post('/gestion-inventario/procesos/{paso}/terminar', [ProcesoController::class, 'terminar'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.terminar');
    Route::post('/gestion-inventario/procesos/{paso}/avance', [ProcesoController::class, 'avance'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.avance');
    Route::post('/gestion-inventario/procesos/{paso}/refacciones', [ProcesoController::class, 'tomarRefaccion'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.refacciones.store');
    Route::delete('/gestion-inventario/procesos/{paso}/refacciones/{refaccion}', [ProcesoController::class, 'quitarRefaccion'])
        ->middleware('can:procesos.trabajar')->whereNumber('refaccion')->name('inventory.procesos.refacciones.quitar');
    Route::post('/gestion-inventario/procesos/{paso}/borrador', [ProcesoController::class, 'borrador'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.borrador');
    Route::post('/gestion-inventario/procesos/foto-chunk', [ProcesoController::class, 'subirFotoChunk'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.fotoChunk');
    // Solo un administrador (lo revisa el controlador).
    Route::post('/gestion-inventario/procesos/{paso}/asignar', [ProcesoController::class, 'asignar'])
        ->middleware('can:procesos.ver')->name('inventory.procesos.asignar');
    Route::post('/gestion-inventario/procesos/{paso}/omitir', [ProcesoController::class, 'omitir'])
        ->middleware('can:procesos.descartar')->name('inventory.procesos.omitir');
    Route::post('/gestion-inventario/procesos/pieza/{pieza}/agregar', [ProcesoController::class, 'agregar'])
        ->middleware('can:procesos.trabajar')->name('inventory.procesos.agregar');

    // Corregir la ruta completa de una pieza (p. ej. desde la entrada, cuando
    // se asignaron mal los procesos). Mismo permiso que registrar la entrada.
    Route::put('/gestion-inventario/procesos/pieza/{pieza}/definir', [ProcesoController::class, 'definir'])
        ->middleware('can:inventario.registrar')->name('inventory.procesos.definir');

    /*
    | La pantalla "Escanear" se reemplazó por Consulta por escaneo: la liga
    | vieja (marcadores, accesos directos) lleva a la nueva.
    */
    Route::redirect('/gestion-inventario/escanear', '/gestion-inventario/consulta-escaneo', 301);

    /*
    | Consulta por escaneo: ficha de 10 s con existencias e historial.
    | Solo lectura, por eso todo es GET.
    */
    Route::middleware('can:inventario.consulta_escaneo')->prefix('gestion-inventario/consulta-escaneo')
        ->name('inventory.consulta.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ConsultaEscaneoController::class, 'index'])->name('index');
            Route::get('/buscar', [\App\Http\Controllers\ConsultaEscaneoController::class, 'buscar'])
                ->middleware('throttle:240,1')->name('buscar');
            Route::get('/ficha', [\App\Http\Controllers\ConsultaEscaneoController::class, 'ficha'])->name('ficha');
            Route::get('/historial', [\App\Http\Controllers\ConsultaEscaneoController::class, 'historial'])->name('historial');
        });

    // Varias etiquetas de un jalón: de los productos o entradas que se marcaron.
    Route::get('/gestion-inventario/etiquetas', [\App\Http\Controllers\EtiquetasController::class, 'lote'])
        ->middleware('can:inventario.ver')->name('inventory.etiquetas.lote');

    // Antes que /{movimiento}: si no, "etiquetas" se leería como un id.
    Route::get('/gestion-inventario/entrada-salida/{movimiento}/etiquetas', [InventoryMovementController::class, 'etiquetas'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.etiquetas');
    // Quién puede editar lo decide EdicionPropia dentro del controlador
    // (permiso de edición, o quien la registró en sus primeras horas).
    Route::get('/gestion-inventario/entrada-salida/{movimiento}/editar', [InventoryMovementController::class, 'edit'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.edit');
    Route::put('/gestion-inventario/entrada-salida/{movimiento}', [InventoryMovementController::class, 'update'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.update');
    Route::get('/gestion-inventario/entrada-salida/{movimiento}', [InventoryMovementController::class, 'show'])
        ->middleware('can:inventario.ver')->name('inventory.movimientos.show');
    Route::delete('/gestion-inventario/entrada-salida/{movimiento}', [InventoryMovementController::class, 'destroy'])
        // Sin can: aquí: lo revisa el controlador con EdicionPropia
        // (inventario.eliminar, o las 8 horas de quien la registró).
        ->name('inventory.movimientos.destroy');
    Route::post('/gestion-inventario/entrada-salida/{movimiento}/cancelar-salida', [InventoryMovementController::class, 'cancelarSalida'])
        ->middleware('can:inventario.eliminar')->name('inventory.movimientos.cancelarSalida');

    // Productos (stock real, contra base de datos)
    Route::get('/gestion-inventario/productos', [ProductoController::class, 'index'])
        ->middleware('can:inventario.ver')->name('inventory.productos.index');
    Route::get('/gestion-inventario/productos/crear', [ProductoController::class, 'create'])
        ->middleware('can:inventario.registrar')->name('inventory.productos.create');
    Route::get('/gestion-inventario/productos/buscar-por-modelo', [ProductoController::class, 'buscarPorModelo'])
        ->middleware('can:inventario.ver')->name('inventory.productos.buscarPorModelo');
    // Sugerencias en vivo del buscador de la barra de categorías.
    Route::get('/gestion-inventario/productos/sugerencias', [ProductoController::class, 'sugerencias'])
        ->middleware(['can:inventario.ver', 'throttle:180,1'])->name('inventory.productos.sugerencias');
    // Series propias para equipo que no trae serial de fábrica.
    Route::post('/gestion-inventario/productos/generar-series', [ProductoController::class, 'generarSeries'])
        ->middleware('can:inventario.registrar')->name('inventory.productos.generarSeries');
    Route::post('/gestion-inventario/productos', [ProductoController::class, 'store'])
        ->middleware('can:inventario.registrar')->name('inventory.productos.store');
    // La ficha del producto: qué entró, cuándo y cuánto hay.
    // Mostrar u ocultar el producto en la tienda en línea. Quién puede lo
    // decide EdicionPropia en el controlador (igual que editar el producto).
    Route::patch('/gestion-inventario/productos/{producto}/tienda', [ProductoController::class, 'tienda'])
        ->middleware('can:inventario.ver')->name('inventory.productos.tienda');
    Route::get('/gestion-inventario/productos/{producto}', [ProductoController::class, 'show'])
        ->middleware('can:inventario.ver')->name('inventory.productos.show');
    // Editar y borrar: quien tiene inventario.editar / inventario.eliminar, o
    // quien lo registró durante sus primeras 8 horas. Por eso estas rutas no
    // llevan can:, lo revisa el controlador con EdicionPropia.
    Route::get('/gestion-inventario/productos/{producto}/editar', [ProductoController::class, 'edit'])
        ->name('inventory.productos.edit');
    Route::put('/gestion-inventario/productos/{producto}', [ProductoController::class, 'update'])
        ->name('inventory.productos.update');
    Route::delete('/gestion-inventario/productos/{producto}', [ProductoController::class, 'destroy'])
        ->name('inventory.productos.destroy');
    Route::post('/gestion-inventario/productos/{producto}/seriales', [ProductoController::class, 'agregarSeriales'])
        ->name('inventory.productos.seriales.store');
    Route::put('/gestion-inventario/productos/{producto}/seriales', [ProductoController::class, 'seriesEnLote'])
        ->name('inventory.productos.seriales.lote');
    Route::put('/gestion-inventario/productos/seriales/{serial}', [ProductoController::class, 'actualizarSerial'])
        ->name('inventory.productos.seriales.update');
    Route::delete('/gestion-inventario/productos/seriales/{serial}', [ProductoController::class, 'eliminarSerial'])
        ->name('inventory.productos.seriales.destroy');
    Route::post('/gestion-inventario/productos/seriales/{serial}/regresar-stock', [ProductoController::class, 'regresarSerialAStock'])
        ->name('inventory.productos.seriales.regresar');

    // Fichas técnicas (nombre + PDF)
    Route::get('/gestion-inventario/fichas-tecnicas', [FichaTecnicaController::class, 'index'])
        ->middleware('can:inventario.ver')->name('inventory.fichas.index');
    Route::get('/gestion-inventario/fichas-tecnicas/crear', [FichaTecnicaController::class, 'create'])
        ->middleware('can:inventario.registrar')->name('inventory.fichas.create');
    Route::post('/gestion-inventario/fichas-tecnicas', [FichaTecnicaController::class, 'store'])
        ->middleware('can:inventario.registrar')->name('inventory.fichas.store');
    Route::get('/gestion-inventario/fichas-tecnicas/{ficha}/editar', [FichaTecnicaController::class, 'edit'])
        ->middleware('can:inventario.editar')->name('inventory.fichas.edit');
    Route::put('/gestion-inventario/fichas-tecnicas/{ficha}', [FichaTecnicaController::class, 'update'])
        ->middleware('can:inventario.editar')->name('inventory.fichas.update');
    Route::delete('/gestion-inventario/fichas-tecnicas/{ficha}', [FichaTecnicaController::class, 'destroy'])
        ->middleware('can:inventario.eliminar')->name('inventory.fichas.destroy');
    Route::get('/gestion-inventario/fichas-tecnicas/{ficha}/descargar', [FichaTecnicaController::class, 'download'])
        ->middleware('can:inventario.ver')->name('inventory.fichas.download');
    // Notas y observaciones dirigidas a un usuario ("te equivocaste en…").
    Route::post('/gestion-inventario/fichas-tecnicas/{ficha}/observaciones', [FichaTecnicaController::class, 'observar'])
        ->middleware('can:inventario.ver')->name('inventory.fichas.observar');
    Route::post('/gestion-inventario/fichas-tecnicas/observaciones/{observacion}/atendida', [FichaTecnicaController::class, 'atender'])
        ->middleware('can:inventario.ver')->name('inventory.fichas.observacion.atender');

    // Paquetes (armados desde productos)
    Route::get('/gestion-inventario/paquetes', [PaqueteController::class, 'index'])
        ->middleware('can:inventario.ver')->name('inventory.paquetes.index');
    Route::get('/gestion-inventario/paquetes/crear', [PaqueteController::class, 'create'])
        ->middleware('can:inventario.registrar')->name('inventory.paquetes.create');
    Route::post('/gestion-inventario/paquetes', [PaqueteController::class, 'store'])
        ->middleware('can:inventario.registrar')->name('inventory.paquetes.store');
    Route::get('/gestion-inventario/paquetes/{paquete}/editar', [PaqueteController::class, 'edit'])
        ->middleware('can:inventario.editar')->name('inventory.paquetes.edit');
    Route::put('/gestion-inventario/paquetes/{paquete}', [PaqueteController::class, 'update'])
        ->middleware('can:inventario.editar')->name('inventory.paquetes.update');
    Route::delete('/gestion-inventario/paquetes/{paquete}', [PaqueteController::class, 'destroy'])
        ->middleware('can:inventario.eliminar')->name('inventory.paquetes.destroy');
});
