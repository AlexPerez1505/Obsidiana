<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\PaqueteriaEnvio;
use App\Models\PaqueteriaGuia;
use App\Models\Producto;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaqueteriaController extends Controller
{
    public function index(): View
    {
        $remisiones = Cotizacion::query()
            ->whereIn('estado', ['aceptada', 'convertida'])
                ->with(['customer', 'items.producto', 'items.equipo'])
            ->latest('updated_at')
            ->get();

        // La venta de cada remisión: sus piezas asignadas son las que van en la salida.
        $ventas = \App\Models\Venta::query()
            ->whereIn('cotizacion_id', $remisiones->pluck('id'))
            ->where('estado', '!=', 'cancelada')
            ->with(['items.seriales:id,venta_item_id,no_serie'])
            ->latest('id')
            ->get()
            ->unique('cotizacion_id')
            ->keyBy('cotizacion_id');

        $remisiones = $remisiones
            ->map(function (Cotizacion $remision) use ($ventas): array {
                $cliente = $remision->customer;
                $destino = collect([$cliente?->municipio, $cliente?->estado])
                    ->filter()
                    ->implode(', ');
                $direccion = $cliente?->direccion ?: collect([$cliente?->calle, $cliente?->colonia])
                    ->filter()
                    ->implode(', ');
                $destino = $destino ?: ($remision->lugar_propuesta ?: $direccion);

                return [
                    'id' => $remision->id,
                    'folio' => $remision->folio ?: (string) $remision->id,
                    'fecha' => $remision->updated_at?->format('Y-m-d'),
                    'cliente' => trim(($cliente?->nombre ?? '').' '.($cliente?->apellido ?? '')),
                    'destino' => $destino,
                    'codigo_postal' => $cliente?->codigo_postal,
                    'direccion' => $direccion,
                    'telefono' => $cliente?->telefono,
                    'customer_id' => $cliente?->id,
                    // Dirección registrada del cliente (no el lugar de la cotización).
                    'cliente_datos' => $cliente ? self::datosCliente($cliente) : null,
                    'venta_folio' => $ventas->get($remision->id)?->folio,
                    // Con venta: lo vendido con sus series asignadas. Sin venta: lo cotizado.
                    'articulos' => $ventas->has($remision->id)
                        ? $this->articulosDeVenta($ventas->get($remision->id))
                        : $remision->items->flatMap(function ($item): array {
                            $nombre = collect([
                                $item->nombre,
                                $item->marca,
                                $item->modelo,
                            ])->filter(fn ($parte) => filled($parte))->implode(' · ');

                            $series = [];
                            if (filled($item->no_series ?? null)) {
                                $series = is_array($item->no_series)
                                    ? $item->no_series
                                    : preg_split('/[,\n]+/', (string) $item->no_series);
                            } elseif ($item->equipo?->serie) {
                                $series = [$item->equipo->serie];
                            } elseif ($item->producto?->no_serie) {
                                $series = preg_split('/[,\n]+/', (string) $item->producto->no_serie);
                            }

                            $cantidad = max(1, (int) ($item->cantidad ?: 1));

                            return collect(range(0, $cantidad - 1))->map(fn (int $indice): array => [
                                'nombre' => $nombre,
                                'serie' => trim((string) ($series[$indice] ?? '')),
                            ])->all();
                        })->values()->all(),
                ];
            })
            ->values();

        $usuarios = User::query()
            ->where('status', User::STATUS_APPROVED)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $usuario): array => [
                'id' => $usuario->id,
                'nombre' => $usuario->name,
            ])
            ->values();

        $envios = PaqueteriaEnvio::query()
            ->with('creador:id,name')
            ->latest('fecha_envio')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (PaqueteriaEnvio $envio): array => $this->envioJson($envio))
            ->values();

        $resumen = [
            'total' => $envios->count(),
            'costo' => (float) $envios->where('costo_pendiente', false)->sum('costo'),
            'en_camino' => $envios->where('estado', 'en_camino')->count(),
            'por_enviar' => $envios->where('estado', 'por_enviar')->count(),
            'por_completar' => $envios->where('costo_pendiente', true)->count(),
        ];

        $guias = PaqueteriaGuia::query()
            ->orderBy('paqueteria')
            ->orderBy('estado')
            ->orderBy('id')
            ->get(['id', 'paqueteria', 'numero_guia', 'capacidad_kg', 'estado', 'envio_id', 'usada_at'])
            ->map(fn (PaqueteriaGuia $guia): array => [
                'id' => $guia->id,
                'paqueteria' => $guia->paqueteria,
                'numero' => $guia->numero_guia,
                'capacidad' => (float) $guia->capacidad_kg,
                'estado' => $guia->estado,
                'envio_id' => $guia->envio_id,
                'usada_at' => $guia->usada_at?->format('Y-m-d H:i'),
            ])
            ->values();

        $guiasFedex = $guias->filter(fn (array $guia): bool =>
            $guia['paqueteria'] === 'FedEx' && $guia['estado'] === 'disponible'
        )->values();

        $catalogoArticulos = Producto::query()
            ->with(['serialesDisponibles:id,producto_id,no_serie'])
            ->orderBy('tipo_equipo')->orderBy('marca')->orderBy('modelo')->get()
            ->map(function (Producto $producto): array {
                $series = $producto->serialesDisponibles->pluck('no_serie')->filter()->values();
                if ($series->isEmpty() && filled($producto->no_serie)) {
                    $series = collect(preg_split('/[,\n]+/', (string) $producto->no_serie))
                        ->map(fn ($serie) => trim((string) $serie))->filter()->values();
                }
                return [
                    'clave' => 'producto-'.$producto->id,
                    'nombre' => collect([$producto->nombreVisible(), $producto->marca, $producto->modelo])->filter()->implode(' · '),
                    'series' => $series->all(),
                ];
            });

        $catalogoArticulos = $catalogoArticulos->concat(
            Equipo::query()->where('activo', true)->orderBy('tipo')->orderBy('marca')->orderBy('modelo')
                ->get(['id', 'tipo', 'subtipo', 'marca', 'modelo', 'serie'])
                ->map(fn (Equipo $equipo): array => [
                    'clave' => 'equipo-'.$equipo->id,
                    'nombre' => collect([$equipo->subtipo ?: $equipo->tipo, $equipo->marca, $equipo->modelo])->filter()->implode(' · '),
                    'series' => filled($equipo->serie) ? [(string) $equipo->serie] : [],
                ])
        )->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return view('admin.paqueteria.index', compact('remisiones', 'usuarios', 'envios', 'resumen', 'guiasFedex', 'guias', 'catalogoArticulos'));
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizarArreglosJson($request, ['articulos', 'paquetes', 'responsables']);
        $data = $request->validate([
            'cotizacion_id' => ['nullable', 'integer', 'exists:cotizaciones,id'],
            'remision_folio' => ['nullable', 'string', 'max:80'],
            'customer_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'direccion_alterna' => ['nullable', 'boolean'],
            'cliente' => ['required', 'string', 'max:255'],
            'destino' => ['required', 'string', 'max:255'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:500'],
            'telefono_receptor' => ['nullable', 'string', 'max:80'],
            'paqueteria' => ['required', 'string', 'max:120'],
            'paqueteria_personalizada' => ['nullable', 'string', 'max:120'],
            'tipo_guia' => ['nullable', 'string', 'in:fisica,virtual,nueva'],
            'guia_id' => ['nullable', 'integer', 'exists:paqueteria_guias,id'],
            'numero_guia' => ['nullable', 'string', 'max:120', 'unique:paqueteria_envios,numero_guia'],
            'capacidad_guia' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'fecha_envio' => ['required', 'date'],
            'fecha_entrega_estimada' => ['nullable', 'date', 'after_or_equal:fecha_envio'],
            'costo' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'costo_pendiente' => ['required', 'boolean'],
            'peso_real' => ['required', 'numeric', 'min:0'],
            'peso_volumetrico' => ['required', 'numeric', 'min:0'],
            'peso_cobro' => ['required', 'numeric', 'min:0'],
            'paquetes_count' => ['required', 'integer', 'min:0'],
            'articulos' => ['nullable', 'array'],
            'paquetes' => ['nullable', 'array'],
            'responsables' => ['nullable', 'array'],
            'responsables.*' => ['nullable'],
            'notas' => ['nullable', 'string', 'max:5000'],
            'ticket' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        if ($data['costo_pendiente']) {
            $data['costo'] = null;
        }

        // Cada artículo que va en el paquete lleva su número de serie, sí o sí.
        $articulos = collect($data['articulos'] ?? [])->filter(fn ($a) => filled($a['nombre'] ?? null))->values();
        $sinSerie = $articulos->filter(fn ($a) => blank(trim((string) ($a['serie'] ?? ''))))->pluck('nombre');
        if ($sinSerie->isNotEmpty()) {
            return response()->json(['message' => 'Falta el número de serie de: '.$sinSerie->unique()->implode(', ').'.'], 422);
        }
        $data['articulos'] = $articulos->map(fn ($a) => ['nombre' => trim($a['nombre']), 'serie' => trim($a['serie'])])->all();
        $data['direccion_alterna'] = (bool) ($data['direccion_alterna'] ?? false);

        if (($data['tipo_guia'] ?? null) === 'fisica') {
            if (empty($data['guia_id'])) {
                return response()->json(['message' => 'Selecciona una guía física disponible.'], 422);
            }
            $guia = PaqueteriaGuia::query()
                ->whereKey($data['guia_id'])
                ->where('paqueteria', 'FedEx')
                ->where('estado', 'disponible')
                ->first();
            if (!$guia) {
                return response()->json(['message' => 'La guía física ya no está disponible. Recarga la pantalla y selecciona otra.'], 422);
            }
            $data['numero_guia'] = $guia->numero_guia;
            $data['capacidad_guia'] = $guia->capacidad_kg;
        }

        $data['estado'] = filled($data['numero_guia'] ?? null) ? 'en_camino' : 'por_enviar';
        $data['created_by'] = $request->user()?->id;
        $data['ticket_path'] = $request->file('ticket')?->store('paqueteria/tickets', 'public');
        unset($data['ticket'], $data['guia_id']);

        $envio = DB::transaction(function () use ($data, $request): PaqueteriaEnvio {
            $envio = PaqueteriaEnvio::create($data);
            if (($data['tipo_guia'] ?? null) === 'fisica') {
                PaqueteriaGuia::query()
                    ->whereKey($request->input('guia_id'))
                    ->where('estado', 'disponible')
                    ->update([
                        'estado' => 'usada',
                        'envio_id' => $envio->id,
                        'usada_at' => now(),
                    ]);
            }
            return $envio;
        });

        return response()->json([
            'message' => 'Envío guardado correctamente.',
            'envio' => $this->envioJson($envio->load('creador:id,name')),
        ], 201);
    }

    /**
     * Busca clientes registrados para el envío (nombre, teléfono o correo) y
     * regresa su dirección para llenar el destino.
     */
    public function clientes(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['clientes' => []]);
        }

        $like = '%'.$q.'%';
        $clientes = \App\Models\Customer::query()
            ->where(function ($w) use ($like) {
                $w->whereRaw("CONCAT_WS(' ', nombre, apellido) LIKE ?", [$like])
                    ->orWhere('telefono', 'like', $like)
                    ->orWhere('gmail', 'like', $like);
            })
            ->orderBy('nombre')
            ->limit(12)
            ->get()
            ->map(fn (\App\Models\Customer $c) => self::datosCliente($c));

        return response()->json(['clientes' => $clientes]);
    }

    /** Lo que el envío necesita de un cliente: nombre, teléfono y su dirección. */
    private static function datosCliente(\App\Models\Customer $c): array
    {
        return [
            'id' => $c->id,
            'nombre' => trim($c->nombre.' '.$c->apellido),
            'telefono' => $c->telefono,
            'destino' => collect([$c->municipio, $c->estado])->filter()->implode(', '),
            'codigo_postal' => $c->codigo_postal,
            'direccion' => $c->direccion ?: collect([$c->calle, $c->colonia])->filter()->implode(', '),
        ];
    }

    /** Artículos de la venta, una fila por pieza, con la serie que se le asignó. */
    private function articulosDeVenta(\App\Models\Venta $venta): array
    {
        return $venta->items->flatMap(function ($item): array {
            $nombre = collect([$item->nombre, $item->marca, $item->modelo])->filter(fn ($p) => filled($p))->implode(' · ');
            $series = $item->seriales->pluck('no_serie')->filter()->values()->all();
            if (! $series && filled($item->no_series)) {
                $series = is_array($item->no_series) ? $item->no_series : preg_split('/[,\n]+/', (string) $item->no_series);
            }
            $cantidad = max(1, (int) ($item->cantidad ?: 1), count($series));

            return collect(range(0, $cantidad - 1))->map(fn (int $i): array => [
                'nombre' => $nombre,
                'serie' => trim((string) ($series[$i] ?? '')),
            ])->all();
        })->values()->all();
    }

    /** Municipios del estado elegido para el destino (catálogo INEGI, en caché). */
    public function municipios(Request $request): JsonResponse
    {
        return response()->json(['municipios' => \App\Support\Mexico::municipios($request->query('estado'))]);
    }

    public function show(PaqueteriaEnvio $paqueteriaEnvio): JsonResponse
    {
        return response()->json(['envio' => $this->envioJson($paqueteriaEnvio->load('creador:id,name'))]);
    }

    /** Paqueterías de la pantalla; cualquier otro nombre se guarda como "Otra". */
    private const PAQUETERIAS = ['FedEx', 'Estafeta', 'DHL', 'Paquetexpress', 'Tres Guerras', 'Castores', 'Autobús'];

    public function update(Request $request, PaqueteriaEnvio $paqueteriaEnvio): JsonResponse
    {
        $this->normalizarArreglosJson($request, ['responsables']);
        $envio = $paqueteriaEnvio;
        $guiaFisica = $envio->tipo_guia === 'fisica';

        $data = $request->validate([
            'cliente' => ['sometimes', 'required', 'string', 'max:255'],
            'destino' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo_postal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'direccion' => ['sometimes', 'nullable', 'string', 'max:500'],
            'telefono_receptor' => ['sometimes', 'nullable', 'string', 'max:80'],
            'paqueteria' => ['sometimes', 'required', 'string', 'max:120'],
            // La guía física viene del inventario de guías: su número no se cambia aquí.
            'numero_guia' => ['sometimes', 'nullable', 'string', 'max:120',
                \Illuminate\Validation\Rule::unique('paqueteria_envios', 'numero_guia')->ignore($envio->id)],
            'fecha_envio' => ['sometimes', 'required', 'date'],
            'fecha_entrega_estimada' => ['nullable', 'date', 'after_or_equal:'.($request->input('fecha_envio') ?: $envio->fecha_envio?->format('Y-m-d'))],
            'costo' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'costo_pendiente' => ['required', 'boolean'],
            'notas' => ['nullable', 'string', 'max:5000'],
            'responsables' => ['nullable', 'array'],
            'ticket' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ], [
            'numero_guia.unique' => 'Ese número de guía ya está en otro envío.',
            'fecha_entrega_estimada.after_or_equal' => 'La entrega estimada no puede ser antes de la fecha de envío.',
        ]);

        if ($guiaFisica) {
            unset($data['numero_guia']);
        }

        // Paquetería: una de la lista o, si no, "Otra" con su nombre.
        if (array_key_exists('paqueteria', $data)) {
            $nombre = trim($data['paqueteria']);
            if ($guiaFisica && $nombre !== 'FedEx') {
                return response()->json(['message' => 'Este envío usa una guía física de FedEx: la paquetería no se puede cambiar.'], 422);
            }
            $data['paqueteria'] = in_array($nombre, self::PAQUETERIAS, true) ? $nombre : 'Otra';
            $data['paqueteria_personalizada'] = $data['paqueteria'] === 'Otra' ? $nombre : null;
        }

        $data['costo'] = $data['costo_pendiente'] ? null : ($data['costo'] ?? $envio->costo);
        if (array_key_exists('numero_guia', $data)) {
            $data['estado'] = filled($data['numero_guia']) ? 'en_camino' : 'por_enviar';
        }

        $ticketViejo = null;
        if ($request->hasFile('ticket')) {
            $ticketViejo = $envio->ticket_path;
            $data['ticket_path'] = $request->file('ticket')->store('paqueteria/tickets', 'public');
        }
        unset($data['ticket']);
        $envio->update($data);

        if ($ticketViejo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($ticketViejo);
        }

        return response()->json([
            'message' => 'Envío actualizado correctamente.',
            'envio' => $this->envioJson($envio->fresh('creador:id,name')),
        ]);
    }

    /**
     * Elimina el envío. Si usaba una guía física, la guía vuelve a quedar
     * disponible para otro envío; el ticket adjunto se borra.
     */
    public function destroy(PaqueteriaEnvio $paqueteriaEnvio): JsonResponse
    {
        $envio = $paqueteriaEnvio;
        $guiaLiberada = DB::transaction(function () use ($envio): bool {
            $liberadas = PaqueteriaGuia::query()->where('envio_id', $envio->id)
                ->update(['estado' => 'disponible', 'envio_id' => null, 'usada_at' => null]);
            $envio->delete();

            return $liberadas > 0;
        });

        if ($envio->ticket_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($envio->ticket_path);
        }

        return response()->json([
            'message' => 'Envío eliminado.'.($guiaLiberada ? ' Su guía física quedó disponible otra vez.' : ''),
        ]);
    }

    private function envioJson(PaqueteriaEnvio $envio): array
    {
        return [
            'id' => $envio->id,
            'cotizacion_id' => $envio->cotizacion_id,
            'remision_folio' => $envio->remision_folio,
            'customer_id' => $envio->customer_id,
            'cliente' => $envio->cliente,
            'direccion_alterna' => (bool) $envio->direccion_alterna,
            'destino' => $envio->destino,
            'codigo_postal' => $envio->codigo_postal,
            'direccion' => $envio->direccion,
            'telefono_receptor' => $envio->telefono_receptor,
            'paqueteria' => $envio->paqueteriaNombre(),
            'tipo_guia' => $envio->tipo_guia,
            'numero_guia' => $envio->numero_guia,
            'fecha_envio' => $envio->fecha_envio?->format('Y-m-d'),
            'fecha_entrega_estimada' => $envio->fecha_entrega_estimada?->format('Y-m-d'),
            'costo' => $envio->costo !== null ? (float) $envio->costo : null,
            'costo_pendiente' => $envio->costo_pendiente,
            'peso_cobro' => (float) $envio->peso_cobro,
            'paquetes_count' => $envio->paquetes_count,
            'estado' => $envio->estado,
            'articulos' => $envio->articulos ?: [],
            'paquetes' => $envio->paquetes ?: [],
            'responsables' => $envio->responsables ?: [],
            'notas' => $envio->notas,
            'ticket_url' => $envio->ticketUrl(),
            'tracking_url' => $envio->trackingUrl(),
            'creador' => $envio->creador?->name,
        ];
    }

    private function normalizarArreglosJson(Request $request, array $campos): void
    {
        foreach ($campos as $campo) {
            $valor = $request->input($campo);
            if (is_string($valor)) {
                $decodificado = json_decode($valor, true);
                $request->merge([$campo => is_array($decodificado) ? $decodificado : []]);
            }
        }
    }
}
