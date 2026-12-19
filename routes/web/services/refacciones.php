<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use App\Models\Refaccion;
use App\Models\Subtype;

Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/gestion-servicios/refacciones', function () {
        $refacciones = Refaccion::latest()->paginate(15);
        $totalRefacciones = Refaccion::count();
        $totalStock = Refaccion::sum('stock');
        $totalSubtypes = Refaccion::distinct('subtype')->count('subtype');
        $totalCompatible = Refaccion::whereNotNull('compatible_with')->where('compatible_with', '!=', '')->count();
        // Gráficas chicas de las tarjetas: altas y piezas que entraron por mes.
        $altas = Refaccion::get(['created_at', 'stock']);
        $serieRefacciones = \App\Support\KpiSerie::mensual($altas, acumulado: true);
        $serieStock = \App\Support\KpiSerie::mensual($altas, valor: fn ($r) => (float) $r->stock);

        $porComprar = app(\App\Services\Almacen\TomaDeRefacciones::class)->porComprar();

        return view('structure.gestion_servicios.Refacciones.Tabla', compact('refacciones', 'totalRefacciones', 'totalStock', 'totalSubtypes', 'totalCompatible', 'serieRefacciones', 'serieStock', 'porComprar'));
    })->name('gestion.servicios.refacciones.index');

    // Una refacción que se pidió comprar (Servicio técnico o Procesos) ya llegó.
    Route::post('/gestion-servicios/refacciones/por-comprar/{tipo}/{id}/llego', function (string $tipo, int $id) {
        app(\App\Services\Almacen\TomaDeRefacciones::class)->llego($tipo, $id);

        return back()->with('status', 'Marcada como comprada: ya llegó.');
    })->whereIn('tipo', ['st', 'proceso'])->whereNumber('id')->name('gestion.servicios.refacciones.llego');

    Route::get('/gestion-servicios/refacciones/crear', function () {
        return view('structure.gestion_servicios.Refacciones.Formulario', [
            'subtypes' => Subtype::orderBy('name')->pluck('name'),
        ]);
    })->name('gestion.servicios.refacciones.create');

    Route::post('/gestion-servicios/refacciones', function (Request $request) {
        $data = $request->validate([
            'subtype_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'compatible_with' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = Storage::disk('public')->putFile('refacciones', $request->file('photo'));
        }

        $data['subtype'] = $data['subtype_name'];
        unset($data['subtype_name']);

        Refaccion::create($data);

        return redirect()->route('gestion.servicios.refacciones.index')
            ->with('success', 'Refacción guardada correctamente.');
    })->name('gestion.servicios.refacciones.store');

    Route::get('/gestion-servicios/refacciones/{refaccion}/editar', function (Refaccion $refaccion) {
        return view('structure.gestion_servicios.Refacciones.Formulario', [
            'subtypes' => Subtype::orderBy('name')->pluck('name'),
            'refaccion' => $refaccion,
        ]);
    })->name('gestion.servicios.refacciones.edit');

    Route::put('/gestion-servicios/refacciones/{refaccion}', function (Request $request, Refaccion $refaccion) {
        $data = $request->validate([
            'subtype_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'compatible_with' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            if ($refaccion->photo_path) {
                Storage::disk('public')->delete($refaccion->photo_path);
            }
            $data['photo_path'] = Storage::disk('public')->putFile('refacciones', $request->file('photo'));
        }

        $data['subtype'] = $data['subtype_name'];
        unset($data['subtype_name']);

        $refaccion->update($data);

        return redirect()->route('gestion.servicios.refacciones.index')
            ->with('success', 'Refacción actualizada correctamente.');
    })->name('gestion.servicios.refacciones.update');

    Route::delete('/gestion-servicios/refacciones/{refaccion}', function (Refaccion $refaccion) {
        if ($refaccion->photo_path) {
            Storage::disk('public')->delete($refaccion->photo_path);
        }
        $refaccion->delete();

        return redirect()->route('gestion.servicios.refacciones.index')
            ->with('success', 'Refacción eliminada correctamente.');
    })->middleware('can:servicios.eliminar')->name('gestion.servicios.refacciones.destroy');
});