<?php

namespace App\Http\Controllers;

use App\Models\OrdenSalida;
use App\Models\OrdenSalidaEvidencia;
use App\Models\OrdenSalidaItem;
use App\Services\Almacen\AsignacionDeSalida;
use App\Services\Almacen\EvidenciaDeSalida;
use App\Services\Almacen\PreparacionDeSalida;
use App\Services\Inventario\VideoPorPedazos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Órdenes de salida: la lista de lo que almacén tiene que preparar y la
 * hoja de cada orden con su checklist y la firma de salida.
 *
 * Lo que se le hace a la orden vive en PreparacionDeSalida, que comparte
 * con la API; aquí solo se decide qué pantalla y qué mensaje enseñar.
 */
class OrdenSalidaController extends Controller
{
    public function __construct(
        private readonly PreparacionDeSalida $salidas,
        private readonly EvidenciaDeSalida $evidencia,
    ) {
    }

    public function index(Request $request): View
    {
        $estado = array_key_exists($request->get('estado'), OrdenSalida::ESTADOS) ? $request->get('estado') : PreparacionDeSalida::ABIERTAS;

        // "Asignadas a mí": lo abierto que me toca preparar.
        $mias = $request->boolean('mias');
        $consulta = OrdenSalida::with(['venta.customer', 'venta.seller', 'items', 'asignadaA']);
        $consulta = $mias
            ? $this->salidas->filtrarPorEstado($consulta, PreparacionDeSalida::ABIERTAS)->where(fn ($q) => $q->where('asignada_a', $request->user()->id)->orWhereHas('items', fn ($i) => $i->where('asignado_a', $request->user()->id)))
            : $this->salidas->filtrarPorEstado($consulta, $estado);

        $ordenes = $consulta
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('structure.gestion_Inventario.ordenes_salida.index', [
            'ordenes' => $ordenes,
            'estado' => $estado,
            'mias' => $mias,
            'conteos' => $this->salidas->conteos() + [
                'mias' => $this->salidas->filtrarPorEstado(OrdenSalida::query(), PreparacionDeSalida::ABIERTAS)->where(fn ($q) => $q->where('asignada_a', $request->user()->id)->orWhereHas('items', fn ($i) => $i->where('asignado_a', $request->user()->id)))->count(),
            ],
        ]);
    }

    public function show(OrdenSalida $orden): View
    {
        // Las piezas de cada partida vienen con su congreso: si el equipo
        // se vendió en uno, no está en el almacén y no hay que buscarlo.
        $orden->load([
            'venta.customer', 'venta.seller', 'preparadaPor', 'entregadaPor', 'asignadaA', 'asignadaPor',
            'items.ventaItem.seriales.congress', 'items.asignadoA', 'evidencias.subidoPor',
        ]);

        $puedeAsignar = auth()->user()->can('salidas.asignar');
        $etapasDeSalida = app(\App\Services\Almacen\EtapasDeSalida::class);
        $etapas = $etapasDeSalida->asegurar($orden);

        return view('structure.gestion_Inventario.ordenes_salida.show', [
            'orden' => $orden,
            'puedePreparar' => auth()->user()->can('salidas.preparar'),
            'puedeAsignar' => $puedeAsignar,
            'preparadores' => $puedeAsignar ? app(AsignacionDeSalida::class)->candidatos() : collect(),
            'etapas' => $etapas,
            // Ya se trabaja por etapas: la preparación y la firma se hacen en ellas.
            'porEtapas' => $etapasDeSalida->activas($orden),
        ]);
    }

    /** Elige quién prepara UN equipo de la orden; a esa persona le llega el aviso. */
    public function asignarItem(Request $request, \App\Models\OrdenSalidaItem $item, AsignacionDeSalida $asignacion): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['nullable', 'integer', 'exists:users,id']]);

        return back()->with('status', $asignacion->asignarItem($item, $data['user_id'] ?? null, $request->user()));
    }

    /** Elige quién prepara el equipo; a esa persona le llega el aviso. */
    public function asignar(Request $request, OrdenSalida $orden, AsignacionDeSalida $asignacion): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['nullable', 'integer', 'exists:users,id']]);

        $mensaje = $asignacion->asignar($orden, $data['user_id'] ?? null, $request->user());

        return back()->with('status', $mensaje);
    }

    /**
     * Hoja impresa de la orden: qué salió, cuándo, quién preparó, quién
     * autorizó la salida y quién recibió, con las firmas. Se puede sacar
     * en cualquier momento; antes de firmar se marca como avance.
     */
    public function pdf(OrdenSalida $orden)
    {
        return $this->salidas->pdf($orden)->stream("{$orden->folio}.pdf");
    }

    /**
     * Hoja de cotejo: lo vendido junto a lo que sale del almacén, partida
     * por partida, con lo que no cuadra dicho en palabras, para que quien da
     * la salida revise el equipo físico antes de firmar.
     */
    public function cotejo(OrdenSalida $orden, \App\Services\Almacen\CotejoDeSalida $cotejo)
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('structure.gestion_Inventario.ordenes_salida.cotejo_pdf', [
            'orden' => $orden,
            'cotejo' => $cotejo->armar($orden),
            'cotejo_por' => auth()->user()->name,
        ])->setPaper('letter')->stream("Cotejo {$orden->folio}.pdf");
    }

    /**
     * Marca o desmarca un paso de una partida (preparado / emplayado),
     * cambia si se emplaya o no, o guarda una observación.
     */
    public function item(Request $request, OrdenSalida $orden, OrdenSalidaItem $item): RedirectResponse
    {
        abort_if($item->orden_salida_id !== $orden->id, 404);

        if ($razon = $this->salidas->razonParaNoMarcar($orden)) {
            return back()->withErrors(['orden' => $razon]);
        }

        $data = $request->validate(PreparacionDeSalida::REGLAS_PARTIDA);

        $this->salidas->marcarPartida($orden, $item, $this->salidas->cambiosDePartida($request, $data));

        return back();
    }

    /**
     * Cierra la preparación: la orden pasa a "Lista para salir" y se queda
     * esperando que alguien firme la salida.
     *
     * Es el relevo entre almacén y quien entrega: el que prepara termina su
     * parte aquí y queda registrado que fue él, aunque la firma la haga otra
     * persona horas o días después.
     */
    public function preparada(Request $request, OrdenSalida $orden): RedirectResponse
    {
        if ($razon = $this->salidas->razonParaNoConfirmar($orden)) {
            return back()->withErrors(['orden' => $razon]);
        }

        $orden->confirmarPreparacion($request->user()->id);

        return back()->with('status', "Orden {$orden->folio} lista para salir. Ya solo falta que alguien firme la salida.");
    }

    /** Notas generales de la orden (instrucciones para almacén, transporte...). */
    public function notas(Request $request, OrdenSalida $orden): RedirectResponse
    {
        $data = $request->validate(PreparacionDeSalida::REGLAS_NOTAS);

        $this->salidas->guardarNotas($orden, $data['notas'] ?? null);

        return back()->with('status', 'Notas guardadas.');
    }

    /**
     * Firma de salida: solo cuando todo está preparado. Firma quien entrega
     * por almacén y quien se lleva el equipo (chofer, cliente, paquetería).
     */
    public function entregar(Request $request, OrdenSalida $orden): RedirectResponse
    {
        if ($razon = $this->salidas->razonParaNoEntregar($orden)) {
            return back()->withErrors(['orden' => $razon]);
        }

        $data = $request->validate(PreparacionDeSalida::REGLAS_ENTREGA, PreparacionDeSalida::MENSAJES_ENTREGA);

        $firmado = $this->salidas->entregar($orden, $request->user()->id, $data['recibe_nombre'], $data['firma_entrega'], $data['firma_recibe']);

        if (! $firmado) {
            return back()->withInput()->withErrors(['firma_recibe' => PreparacionDeSalida::FIRMA_INVALIDA]);
        }

        return redirect()->route('inventory.salidas.show', $orden)
            ->with('status', "Salida {$orden->folio} firmada. El equipo ya salió.");
    }

    /**
     * Una foto de evidencia. La pantalla manda cada foto en su propia
     * petición, una tras otra: así no hay tope de cuántas se suben y
     * ninguna petición rebasa el tamaño máximo del servidor. Regresa el
     * cuadro ya pintado para sumarlo a la galería sin recargar.
     */
    public function evidenciaFoto(Request $request, OrdenSalida $orden): JsonResponse
    {
        if ($razon = $this->evidencia->razonParaNoSubir($orden)) {
            abort(409, $razon);
        }

        $data = $request->validate(EvidenciaDeSalida::reglasFoto() + ['etapa' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\OrdenSalidaEtapa::ETAPAS))]], EvidenciaDeSalida::MENSAJES);
        $this->exigirEtapaAbierta($request, $orden, $data['etapa'] ?? null);

        $nueva = filled($data['foto_path'] ?? null)
            ? $this->evidencia->guardarFotoArmada($orden, $data['foto_path'], $data['nombre'] ?? null, $request->user()->id)
            : $this->evidencia->guardarFoto($orden, $request->file('foto'), $request->user()->id);

        if (! empty($data['etapa'])) {
            $nueva->update(['etapa' => $data['etapa']]);
        }

        return $this->evidenciaSubida($request, $orden, $nueva, 'Foto agregada.');
    }

    /**
     * Un pedazo de foto: cualquier formato y sin tope de tamaño (se manda
     * en pedazos de 4MB). Al armarse, la pantalla la registra con foto_path.
     */
    public function evidenciaFotoChunk(Request $request, OrdenSalida $orden, \App\Services\Inventario\FotoPorPedazos $fotos): JsonResponse
    {
        if ($razon = $this->evidencia->razonParaNoSubir($orden)) {
            abort(409, $razon);
        }

        $data = $request->validate(\App\Services\Inventario\FotoPorPedazos::reglas());

        try {
            return response()->json($fotos->recibir($request->file('chunk'), $data['upload_id'], (int) $data['index'], (int) $data['total'], $data['extension']));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        }
    }

    /**
     * Un pedazo del video de evidencia (mismo armado por pedazos que el
     * video de las entradas). Con el último, el video queda registrado.
     */
    public function evidenciaVideo(Request $request, OrdenSalida $orden): JsonResponse
    {
        if ($razon = $this->evidencia->razonParaNoSubir($orden)) {
            abort(409, $razon);
        }

        $data = $request->validate([...VideoPorPedazos::reglas(), ...EvidenciaDeSalida::REGLAS_VIDEO, 'etapa' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\OrdenSalidaEtapa::ETAPAS))]]);
        $this->exigirEtapaAbierta($request, $orden, $data['etapa'] ?? null);

        $resultado = $this->evidencia->recibirPedazoDeVideo($orden, $request->file('chunk'), $data, $request->user()->id);

        if (! isset($resultado['evidencia'])) {
            return response()->json(['status' => $resultado['status']]);
        }

        if (! empty($data['etapa'])) {
            $resultado['evidencia']->update(['etapa' => $data['etapa']]);
        }

        return $this->evidenciaSubida($request, $orden, $resultado['evidencia'], 'Video agregado.');
    }

    /** Quita una foto o un video, con todo y su archivo. */
    public function borrarEvidencia(Request $request, OrdenSalida $orden, OrdenSalidaEvidencia $evidencia): JsonResponse|RedirectResponse
    {
        abort_if($evidencia->orden_salida_id !== $orden->id, 404);
        abort_unless($evidencia->puedeBorrarla($request->user()), 403, 'No tienes permiso para eliminar esta evidencia.');

        if ($razon = $this->evidencia->razonParaNoBorrar($orden)) {
            abort(409, $razon);
        }

        $tipo = $evidencia->esVideo() ? 'Video eliminado.' : 'Foto eliminada.';
        $evidencia->delete();

        if (! $request->expectsJson()) {
            return back()->with('status', $tipo);
        }

        return response()->json([
            'message' => $tipo,
            'conteo' => $orden->conteoEvidencias(),
        ]);
    }

    /** La evidencia de una etapa se sube mientras se trabaja, o al corregirla (desbloqueada). */
    private function exigirEtapaAbierta(Request $request, OrdenSalida $orden, ?string $etapa): void
    {
        if (! $etapa) {
            return;
        }

        $e = $orden->etapas()->where('etapa', $etapa)->first();
        $etapas = app(\App\Services\Almacen\EtapasDeSalida::class);

        if ($e && ! $etapas->puedeEditar($request->user(), $e->setRelation('orden', $orden))) {
            abort(409, $e->terminada()
                ? 'Esta etapa ya se terminó: pulsa «Editar» para corregirla.'
                : ($etapas->razonParaNoTrabajar($request->user(), $e) ?? 'No puedes subir evidencia a esta etapa.'));
        }
    }

    private function evidenciaSubida(Request $request, OrdenSalida $orden, OrdenSalidaEvidencia $nueva, string $mensaje): JsonResponse
    {
        $nueva->load('subidoPor');

        return response()->json([
            'status' => 'listo',
            'message' => $mensaje,
            'evidencia' => ['id' => $nueva->id, 'tipo' => $nueva->tipo, 'url' => $nueva->url()],
            'html' => view('structure.gestion_Inventario.ordenes_salida._evidencia', [
                'orden' => $orden,
                'evidencia' => $nueva,
                'borrable' => $nueva->puedeBorrarla($request->user()),
            ])->render(),
            'conteo' => $orden->conteoEvidencias(),
        ], 201);
    }
}
