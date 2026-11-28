<?php

namespace App\Http\Controllers\Commercial;

use App\Http\Controllers\Controller;
use App\Models\ClienteImportacion;
use App\Services\Clientes\ImportacionClientes;
use App\Services\Clientes\ImportacionInvalida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Importar clientes desde Excel: subir → vista previa → confirmar → resumen.
 * Todo con el permiso clientes.importar (solo administradores).
 */
class ImportacionClientesController extends Controller
{
    private const DISCO = 'local';

    public function __construct(private readonly ImportacionClientes $importador)
    {
    }

    /** Pantalla para subir el archivo, con las importaciones anteriores. */
    public function create(): View
    {
        return view('structure.commercial_management.customers.importar', [
            'historial' => ClienteImportacion::query()->with('usuario')->latest()->limit(15)->get(),
            'maxFilas' => ImportacionClientes::MAX_FILAS,
        ]);
    }

    /** Sube el archivo y arma la vista previa, sin guardar clientes. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ], [
            'archivo.required' => 'Elige el archivo de Excel.',
            'archivo.mimes' => 'El archivo debe ser de Excel (.xlsx).',
            'archivo.max' => 'El archivo pesa más de 10 MB.',
        ]);

        $archivo = $request->file('archivo');
        $ruta = $archivo->storeAs('importaciones-clientes', now()->format('Ymd-His').'-'.Str::random(8).'.xlsx', self::DISCO);

        try {
            $importacion = $this->importador->prevista(Storage::disk(self::DISCO)->path($ruta), $ruta, $archivo->getClientOriginalName(), $request->user());
        } catch (ImportacionInvalida $e) {
            Storage::disk(self::DISCO)->delete($ruta);

            return back()->withErrors(['archivo' => $e->getMessage()]);
        }

        return redirect()->route('commercial.clientes.importar.show', $importacion);
    }

    /** Vista previa (sin confirmar) o resumen (ya importada). */
    public function show(ClienteImportacion $importacion): View
    {
        return view('structure.commercial_management.customers.importacion', [
            'importacion' => $importacion->load('usuario'),
        ]);
    }

    public function confirmar(ClienteImportacion $importacion): RedirectResponse
    {
        $ruta = Storage::disk(self::DISCO)->path($importacion->archivo_path);

        if (! is_file($ruta)) {
            return back()->withErrors(['importacion' => 'Ya no está el archivo de esta vista previa. Súbelo otra vez.']);
        }

        try {
            $importacion = $this->importador->importar($importacion, $ruta);
        } catch (ImportacionInvalida $e) {
            return back()->withErrors(['importacion' => $e->getMessage()]);
        }

        return redirect()->route('commercial.clientes.importar.show', $importacion)
            ->with('status', 'Se importaron '.number_format($importacion->creados).' clientes.');
    }

    /** Excel con las filas omitidas, con error o con aviso. */
    public function problemas(ClienteImportacion $importacion): StreamedResponse
    {
        $libro = $this->importador->excelDeProblemas($importacion);
        $nombre = 'revisar-importacion-'.$importacion->id.'.xlsx';

        return response()->streamDownload(function () use ($libro) {
            IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        }, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Plantilla vacía con la hoja y los encabezados que se esperan. */
    public function plantilla(): StreamedResponse
    {
        $libro = $this->importador->plantilla();

        return response()->streamDownload(function () use ($libro) {
            IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        }, 'plantilla-importar-clientes.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Descarta una vista previa que no se va a confirmar. */
    public function destroy(ClienteImportacion $importacion): RedirectResponse
    {
        if (! $importacion->revisada()) {
            return back()->withErrors(['importacion' => 'Una importación ya confirmada no se descarta: queda en la bitácora.']);
        }

        Storage::disk(self::DISCO)->delete($importacion->archivo_path);
        $importacion->delete();

        return redirect()->route('commercial.clientes.importar')->with('status', 'Se descartó la vista previa. No se guardó ningún cliente.');
    }
}
