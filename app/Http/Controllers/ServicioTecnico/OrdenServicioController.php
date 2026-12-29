<?php

namespace App\Http\Controllers\ServicioTecnico;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\EquipmentType;
use App\Models\EquipoCliente;
use App\Models\OrdenServicio;
use App\Models\OrdenServicioEvidencia;
use App\Models\OrdenServicioPrueba;
use App\Models\Refaccion;
use App\Services\ServicioTecnico\OrdenesServicio;
use App\Support\LogoPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrdenServicioController extends Controller
{
    private const VISTAS = 'structure.servicio_tecnico.';

    public function __construct(private readonly OrdenesServicio $ordenes)
    {
    }

    /* ------------------------------- Bandejas ------------------------------- */

    public function index(Request $request): View
    {
        $user = $request->user();
        $base = OrdenServicio::query()->visiblesPara($user);

        $conteos = (clone $base)->selectRaw('estado, count(*) n')->groupBy('estado')->pluck('n', 'estado');

        $q = trim((string) $request->query('q'));
        $ordenes = (clone $base)
            ->with(['customer', 'equipo', 'ingeniero', 'receptor', 'venta.cobros'])
            ->when($request->query('estado'), fn ($w, $e) => $e === 'sin_reparar' ? $w->where('sin_reparar', true) : $w->whereIn('estado', explode(',', (string) $e)))
            ->when($request->query('ingeniero'), fn ($w, $i) => $i === 'sin' ? $w->whereNull('ingeniero_id') : $w->where('ingeniero_id', $i))
            ->when($request->query('saldo') === 'con', fn ($w) => $w->whereHas('venta', fn ($v) => $v->where('estado', '!=', 'cancelada')
                ->whereRaw('total > (SELECT COALESCE(SUM(c.monto), 0) FROM cobros c WHERE c.venta_id = ventas.id)')))
            ->when($request->query('saldo') === 'sin_venta', fn ($w) => $w->whereIn('estado', [OrdenServicio::LISTA_DEVOLUCION, OrdenServicio::ENTREGADA])
                ->where('sin_cargos', false)->whereDoesntHave('venta'))
            ->when($request->query('desde'), fn ($w, $d) => $w->whereDate('recibida_en', '>=', $d))
            ->when($request->query('hasta'), fn ($w, $d) => $w->whereDate('recibida_en', '<=', $d))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.$q.'%';
                $w->where(fn ($s) => $s->where('folio', 'like', $like)->orWhere('guia_entrada', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->where('nombre', 'like', $like)->orWhere('apellido', 'like', $like))
                    ->orWhereHas('equipo', fn ($e) => $e->where('modelo', 'like', $like)->orWhere('serie', 'like', $like)
                        ->orWhere('marca', 'like', $like)->orWhere('inventario_cliente', 'like', $like)));
            })
            ->latest('id')
            ->paginate(30)->withQueryString();

        return view(self::VISTAS.'index', [
            'ordenes' => $ordenes,
            'conteos' => $conteos,
            'ingenieros' => $user->can('st.ver_todas') ? $this->ordenes->ingenieros() : collect(),
        ]);
    }

    public function misOrdenes(Request $request): View
    {
        $mias = OrdenServicio::query()->where('ingeniero_id', $request->user()->id)
            ->with(['customer', 'equipo', 'receptor'])->latest('updated_at')->get();

        return view(self::VISTAS.'mis_ordenes', [
            'grupos' => [
                'Regresadas de validación' => $mias->filter(fn ($o) => $o->regresadaDeValidacion()),
                'Por revisar' => $mias->where('estado', OrdenServicio::ASIGNADA),
                'En diagnóstico' => $mias->where('estado', OrdenServicio::EN_DIAGNOSTICO),
                'Por reparar (cliente aprobó)' => $mias->where('estado', OrdenServicio::APROBADA),
                'En reparación' => $mias->filter(fn ($o) => in_array($o->estado, [OrdenServicio::EN_REPARACION, OrdenServicio::AMPLIACION_PENDIENTE], true) && ! $o->regresadaDeValidacion()),
                'Esperando refacción' => $mias->where('estado', OrdenServicio::ESPERA_REFACCION),
                'Esperando al cliente' => $mias->whereIn('estado', [OrdenServicio::DIAGNOSTICO_PUBLICADO, OrdenServicio::ESPERANDO_DECISION]),
                'En validación' => $mias->where('estado', OrdenServicio::EN_VALIDACION),
                // Lo que no cae arriba y sigue abierto no se pierde de vista.
                'Otras abiertas' => $mias->filter(fn ($o) => ! in_array($o->estado, [
                    OrdenServicio::ASIGNADA, OrdenServicio::EN_DIAGNOSTICO, OrdenServicio::APROBADA, OrdenServicio::EN_REPARACION,
                    OrdenServicio::AMPLIACION_PENDIENTE, OrdenServicio::ESPERA_REFACCION, OrdenServicio::DIAGNOSTICO_PUBLICADO,
                    OrdenServicio::ESPERANDO_DECISION, OrdenServicio::EN_VALIDACION, OrdenServicio::ENTREGADA, OrdenServicio::CANCELADA,
                ], true) && ! $o->regresadaDeValidacion()),
            ],
        ]);
    }

    /* ------------------------------- Recepción ------------------------------ */

    public function create(Request $request): View
    {
        // "Recibir otro equipo de este envío": mismo cliente, contacto y guía.
        $desde = $request->integer('desde') ? OrdenServicio::with(['customer', 'contacto'])->find($request->integer('desde')) : null;
        if ($desde && ! $desde->visiblePara($request->user())) {
            $desde = null;
        }

        return view(self::VISTAS.'recibir', [
            'tipos' => EquipmentType::query()->orderBy('name')->get(['id', 'name']),
            'catalogo' => $this->catalogoMarcas(),
            'desde' => $desde,
        ]);
    }

    /**
     * Marcas y modelos del catálogo por tipo de equipo, para elegirlos en la
     * recepción en vez de escribirlos: {tipo_id: [{marca, modelos: [{n, s}]}]}.
     * "s" es el subtipo del modelo (gastroscopio, procesador…): dice qué
     * accesorios suelen llegar con él. Siempre queda "Otra" para marcas que
     * no manejamos.
     */
    private function catalogoMarcas(): array
    {
        $catalogo = [];

        $tipos = EquipmentType::with(['subtypes.brands:id,name', 'subtypes.equipmentModels.brand:id,name'])->get(['id']);

        foreach ($tipos as $tipo) {
            $marcas = [];
            foreach ($tipo->subtypes as $sub) {
                foreach ($sub->brands as $b) {
                    $marcas[$b->name] ??= [];
                }
                foreach ($sub->equipmentModels as $m) {
                    if ($m->brand) {
                        $marcas[$m->brand->name][$m->name] = $sub->name;
                    }
                }
            }
            ksort($marcas, SORT_NATURAL | SORT_FLAG_CASE);

            $catalogo[$tipo->id] = collect($marcas)->map(function ($modelos, $marca) {
                ksort($modelos, SORT_NATURAL | SORT_FLAG_CASE);

                return ['marca' => $marca, 'modelos' => collect($modelos)->map(fn ($s, $n) => ['n' => (string) $n, 's' => $s])->values()->all()];
            })->values()->all();
        }

        return $catalogo;
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['serie' => in_array(mb_strtoupper(trim((string) $request->input('serie'))), ['S/N', 'SN', 'N/A', '-'], true) ? null : $request->input('serie')]);

        $d = $request->validate([
            'customer_id' => ['required', 'exists:clientes,id'],
            'contacto_id' => ['nullable', 'integer'],
            'contacto_nombre' => ['nullable', 'string', 'max:160'],
            'contacto_puesto' => ['nullable', 'string', 'max:120'],
            'contacto_telefono' => ['nullable', 'string', 'max:20'],
            'contacto_correo' => ['nullable', 'email', 'max:160'],
            'equipo_cliente_id' => ['nullable', 'integer'],
            'equipment_type_id' => ['nullable', 'exists:equipment_types,id'],
            'tipo' => ['nullable', 'string', 'max:120', 'required_without_all:equipo_cliente_id,equipment_type_id'],
            'marca' => ['nullable', 'string', 'max:120'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'serie' => ['nullable', 'string', 'max:120'],
            'inventario_cliente' => ['nullable', 'string', 'max:120'],
            'llegada' => ['required', Rule::in(['instalaciones', 'paqueteria'])],
            'paqueteria_entrada' => ['nullable', 'string', 'max:80'],
            'guia_entrada' => ['nullable', 'string', 'max:80', 'required_if:llegada,paqueteria'],
            'falla_reportada' => ['required', 'string', 'max:3000'],
            'condicion_fisica' => ['required', 'string', 'max:3000'],
            'accesorios' => ['nullable', 'array'],
            'accesorios.*' => ['string'],
            'accesorios_otros' => ['nullable', 'string', 'max:300'],
            'acepta_cargo_diagnostico' => ['nullable', 'boolean'],
            'cargo_diagnostico' => ['nullable', 'numeric', 'min:0', 'required_if:acepta_cargo_diagnostico,1'],
            'fotos' => ['required', 'array', 'min:1', 'max:20'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:15360'],
        ], [
            'customer_id.required' => 'Elige el cliente.',
            'tipo.required_without_all' => 'Indica el tipo de equipo.',
            'guia_entrada.required_if' => 'Escribe la guía con la que llegó.',
            'falla_reportada.required' => 'Escribe la falla que reporta el cliente.',
            'condicion_fisica.required' => 'Describe cómo llega el equipo (golpes, rayones, piezas sueltas…).',
            'fotos.required' => 'Toma al menos una foto del equipo como llegó.',
            'cargo_diagnostico.required_if' => 'Indica de cuánto es el cargo de diagnóstico que aceptó.',
        ]);

        if (empty($d['equipo_cliente_id']) && blank($d['serie'] ?? null) && ! $request->boolean('sin_serie')) {
            return back()->withInput()->withErrors(['serie' => 'Escribe el número de serie, o marca «No tiene serie visible».']);
        }

        $orden = $this->ordenes->recibir($d, $request->file('fotos', []), $request->user());

        return redirect()->route('st.show', $orden)
            ->with('status', 'Se abrió la orden '.$orden->folio.'. Ya puedes descargar el comprobante de recepción.');
    }

    /** Editar los datos de la recepción (cliente, contacto, equipo, llegada, falla…). */
    public function edit(Request $request, OrdenServicio $orden): View
    {
        $this->visible($request, $orden);
        abort_if(in_array($orden->estado, [OrdenServicio::ENTREGADA, OrdenServicio::CANCELADA], true), 403, 'Esta orden ya está cerrada.');
        $orden->load(['customer', 'contacto', 'equipo']);

        return view(self::VISTAS.'editar', [
            'o' => $orden,
            'tipos' => EquipmentType::query()->orderBy('name')->get(['id', 'name']),
            'contactos' => \App\Models\ClienteContacto::query()->where('customer_id', $orden->customer_id)->where('activo', true)
                ->orderBy('nombre')->get(['id', 'nombre', 'puesto', 'telefono', 'correo']),
        ]);
    }

    public function update(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $request->merge(['serie' => in_array(mb_strtoupper(trim((string) $request->input('serie'))), ['S/N', 'SN', 'N/A', '-'], true) ? null : $request->input('serie')]);

        $d = $request->validate([
            'customer_id' => ['required', 'exists:clientes,id'],
            'contacto_id' => ['nullable', 'integer'],
            'contacto_nombre' => ['nullable', 'string', 'max:160'],
            'contacto_puesto' => ['nullable', 'string', 'max:120'],
            'contacto_telefono' => ['nullable', 'string', 'max:20'],
            'contacto_correo' => ['nullable', 'email', 'max:160'],
            'equipment_type_id' => ['nullable', 'exists:equipment_types,id'],
            'tipo' => ['nullable', 'string', 'max:120'],
            'marca' => ['nullable', 'string', 'max:120'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'serie' => ['nullable', 'string', 'max:120'],
            'inventario_cliente' => ['nullable', 'string', 'max:120'],
            'llegada' => ['required', Rule::in(['instalaciones', 'paqueteria'])],
            'paqueteria_entrada' => ['nullable', 'string', 'max:80'],
            'guia_entrada' => ['nullable', 'string', 'max:80', 'required_if:llegada,paqueteria'],
            'falla_reportada' => ['required', 'string', 'max:3000'],
            'condicion_fisica' => ['required', 'string', 'max:3000'],
            'accesorios' => ['nullable', 'array'],
            'accesorios.*' => ['string'],
            'accesorios_otros' => ['nullable', 'string', 'max:300'],
            'acepta_cargo_diagnostico' => ['nullable', 'boolean'],
            'cargo_diagnostico' => ['nullable', 'numeric', 'min:0', 'required_if:acepta_cargo_diagnostico,1'],
        ], [
            'customer_id.required' => 'Elige el cliente.',
            'guia_entrada.required_if' => 'Escribe la guía con la que llegó.',
            'falla_reportada.required' => 'Escribe la falla que reporta el cliente.',
            'condicion_fisica.required' => 'Describe cómo llegó el equipo.',
            'cargo_diagnostico.required_if' => 'Indica de cuánto es el cargo de diagnóstico que aceptó.',
        ]);

        $this->ordenes->actualizarRecepcion($orden, $d, $request->user());

        return redirect()->route('st.show', $orden)->with('status', 'Se guardaron los cambios de la orden '.$orden->folio.'.');
    }

    /** Buscador de clientes para la recepción. */
    public function clientes(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['clientes' => []]);
        }

        $lista = \App\Support\BusquedaLibre::aplicar(
            Customer::query(), ['nombre', 'apellido', 'telefono', 'gmail', 'rfc', 'municipio', 'estado'], $q
        )
            ->orderBy('nombre')->limit(15)->get(['id', 'nombre', 'apellido', 'telefono', 'gmail', 'municipio', 'estado']);

        return response()->json(['clientes' => $lista->map(fn ($c) => [
            'id' => $c->id,
            'nombre' => trim($c->nombre.' '.$c->apellido),
            'detalle' => collect([$c->telefono, $c->municipio, $c->estado])->filter()->implode(' · '),
        ])]);
    }

    /** Contactos y equipos que ya tiene el cliente. */
    public function expediente(Customer $cliente): JsonResponse
    {
        $equipos = EquipoCliente::query()->where('customer_id', $cliente->id)->with(['garantia', 'ordenes'])->latest('id')->get();

        return response()->json([
            'contactos' => \App\Models\ClienteContacto::query()->where('customer_id', $cliente->id)->where('activo', true)
                ->orderBy('nombre')->get(['id', 'nombre', 'puesto', 'telefono', 'correo']),
            'equipos' => $equipos->map(function (EquipoCliente $e) {
                $abierta = $e->ordenes->first(fn ($o) => in_array($o->estado, OrdenesServicio::ABIERTAS, true));

                return [
                    'id' => $e->id,
                    'nombre' => $e->nombre(),
                    'tipo' => $e->tipo,
                    'serie' => $e->serie,
                    'inventario' => $e->inventario_cliente,
                    'servicios' => $e->ordenes->count(),
                    'abierta' => $abierta?->folio,
                    'garantia' => $e->garantia ? ['folio' => $e->garantia->folio, 'vence' => $e->garantia->vence?->format('d/m/Y'),
                        'vigente' => $e->garantia->vence && $e->garantia->vence->isFuture()] : null,
                ];
            }),
        ]);
    }

    /* -------------------------------- Detalle ------------------------------- */

    public function show(Request $request, OrdenServicio $orden): View
    {
        $this->visible($request, $orden);
        app(\App\Services\ServicioTecnico\Presupuestos::class)->revisarVencimientos($orden);
        $orden->refresh()->load(['customer', 'contacto', 'equipo.garantia', 'ingeniero', 'receptor', 'evidencias.autor',
            'asignaciones.ingeniero', 'asignaciones.anterior', 'asignaciones.asignadaPor', 'pruebas', 'eventos.usuario',
            'presupuestos.conceptos', 'presupuestos.decisiones.capturista', 'presupuestos.creador', 'trabajos.autor',
            'validaciones.validador', 'validaciones.pruebas', 'validador', 'venta.cobros', 'entregadaPor']);

        $user = $request->user();
        $reparaciones = app(\App\Services\ServicioTecnico\Reparaciones::class);

        return view(self::VISTAS.'show', [
            'o' => $orden,
            'esIngeniero' => (int) $orden->ingeniero_id === (int) $user->id || $user->isAdmin(),
            'ingenieros' => $user->can('st.asignar') ? $this->ordenes->ingenieros() : collect(),
            'falta' => $this->ordenes->faltaParaPublicar($orden),
            'faltaValidar' => $reparaciones->faltaParaValidar($orden),
            'criterios' => $orden->estado === OrdenServicio::EN_VALIDACION ? $reparaciones->criterios($orden) : collect(),
            'puedeValidar' => $user->can('st.validar') && (int) $orden->ingeniero_id !== (int) $user->id,
            'verCostos' => $user->can('st.ver_costos'),
            'mismoEnvio' => $orden->delMismoEnvio(),
            'refacciones' => Refaccion::query()->orderBy('name')->limit(1000)->get(['id', 'name', 'subtype', 'stock', 'price']),
            'resultados' => OrdenServicioPrueba::RESULTADOS,
        ]);
    }

    public function comprobante(Request $request, OrdenServicio $orden)
    {
        $this->visible($request, $orden);

        return self::pdfComprobante($orden)->stream('Recepcion-'.$orden->folio.'.pdf');
    }

    /** El mismo comprobante sirve para el portal del cliente. */
    public static function pdfComprobante(OrdenServicio $orden)
    {
        $orden->load(['customer', 'contacto', 'equipo', 'receptor', 'evidencias']);

        $fotos = $orden->evidencias->where('etapa', 'recepcion')->where('publica', true)
            ->filter(fn ($e) => $e->esImagen() && in_array($e->mime, ['image/jpeg', 'image/png', 'image/webp'], true))
            ->take(4)
            ->map(function ($e) {
                $ruta = Storage::disk(OrdenesServicio::DISCO)->path($e->path);

                return is_file($ruta) ? 'data:'.$e->mime.';base64,'.base64_encode(file_get_contents($ruta)) : null;
            })->filter()->values();

        return Pdf::loadView(self::VISTAS.'pdf.comprobante', [
            'o' => $orden,
            'logo' => LogoPdf::dataUri(),
            'fotos' => $fotos,
            'qr' => \App\Support\CodigoQr::dataUri($orden->urlCliente()),
        ])->setPaper('letter');
    }

    /* -------------------------------- Acciones ------------------------------ */

    public function asignar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate([
            'ingeniero_id' => ['required', 'integer'],
            'nota' => ['nullable', 'string', 'max:500'],
        ], ['ingeniero_id.required' => 'Elige al ingeniero.']);

        $orden = $this->ordenes->asignar($orden, (int) $d['ingeniero_id'], $d['nota'] ?? null, $request->user());

        return back()->with('status', 'Se asignó '.$orden->folio.' a '.$orden->ingeniero->name.'. Ya le llegó el aviso.');
    }

    public function iniciarDiagnostico(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $this->ordenes->iniciarDiagnostico($orden, $request->user());

        return back()->with('status', 'Diagnóstico iniciado. El cliente ya ve que su equipo está en revisión.');
    }

    public function guardarDiagnostico(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate([
            'falla_confirmada' => ['nullable', 'string', 'max:5000'],
            'diagnostico_cliente' => ['nullable', 'string', 'max:5000'],
            'trabajo_sugerido' => ['nullable', 'string', 'max:5000'],
            'notas_internas' => ['nullable', 'string', 'max:5000'],
            'pruebas' => ['nullable', 'array', 'max:60'],
            'pruebas.*.prueba' => ['nullable', 'string', 'max:200'],
            'pruebas.*.resultado' => ['nullable', Rule::in(array_keys(OrdenServicioPrueba::RESULTADOS))],
            'pruebas.*.observacion' => ['nullable', 'string', 'max:500'],
            'refacciones' => ['nullable', 'array', 'max:60'],
            'refacciones.*.nombre' => ['nullable', 'string', 'max:255'],
            'refacciones.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:999'],
            'refacciones.*.refaccion_id' => ['nullable', 'integer', 'exists:refacciones,id'],
        ]);

        $correccion = ! $orden->diagnosticoEditable();
        $orden = $this->ordenes->guardarDiagnostico($orden, $d, $request->user());

        if ($correccion) {
            return redirect()->to(route('st.show', $orden).'#diagnostico')
                ->with('status', 'Se guardaron los cambios del diagnóstico. El cliente ya ve la versión corregida.');
        }

        if ($request->boolean('publicar')) {
            $this->ordenes->publicarDiagnostico($orden, $request->user());

            return back()->with('status', 'Se publicó el diagnóstico. El cliente ya lo puede ver en su seguimiento.');
        }

        return back()->with('status', 'Se guardó el diagnóstico. Todavía no lo ve el cliente.');
    }

    public function publicarDiagnostico(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $this->ordenes->publicarDiagnostico($orden, $request->user());

        return back()->with('status', 'Se publicó el diagnóstico. El cliente ya lo puede ver en su seguimiento.');
    }

    public function subirEvidencias(Request $request, OrdenServicio $orden): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->visible($request, $orden);
        // Videos del celular pesan mucho: hasta 200 MB por archivo.
        $d = $request->validate([
            'etapa' => ['required', Rule::in(['recepcion', 'diagnostico', 'reparacion'])],
            'momento' => ['nullable', Rule::in(array_keys(\App\Models\OrdenServicioEvidencia::MOMENTOS)), 'required_if:etapa,reparacion'],
            'publica' => ['nullable', 'boolean'],
            'archivos' => ['required', 'array', 'min:1', 'max:30'],
            'archivos.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,heic,heif,pdf,mp4,mov,m4v,3gp,webm', 'max:204800'],
        ], [
            'archivos.required' => 'Elige al menos un archivo.',
            'archivos.max' => 'Máximo 30 archivos a la vez.',
            'archivos.*.max' => 'Un archivo pesa más de 200 MB.',
            'archivos.*.mimes' => 'Solo fotos, videos o PDF.',
            'archivos.*.uploaded' => 'Un archivo no se pudo subir. Vuelve a intentarlo.',
        ]);

        $user = $request->user();
        abort_unless($d['etapa'] === 'recepcion' ? $user->can('st.recibir') : ((int) $orden->ingeniero_id === (int) $user->id || $user->isAdmin()), 403);

        $n = $this->ordenes->agregarEvidencias($orden, $request->file('archivos', []), $d['etapa'], $request->boolean('publica'), $user,
            $d['etapa'] === 'reparacion' ? $d['momento'] : null);

        // La pantalla sube los archivos de uno en uno y avisa al terminar.
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'n' => $n]);
        }

        return redirect(route('st.show', $orden).($d['etapa'] === 'reparacion' ? '#reparacion' : ''))->with('status', 'Se agregaron '.$n.' archivo(s).');
    }

    public function evidencia(Request $request, OrdenServicioEvidencia $evidencia)
    {
        $this->visible($request, $evidencia->orden);

        return Storage::disk(OrdenesServicio::DISCO)->response($evidencia->path, $evidencia->nombre);
    }

    public function visibilidad(Request $request, OrdenServicioEvidencia $evidencia): RedirectResponse
    {
        $this->visible($request, $evidencia->orden);
        $user = $request->user();
        abort_unless((int) $evidencia->orden->ingeniero_id === (int) $user->id || $user->can('st.asignar'), 403);

        $this->ordenes->cambiarVisibilidad($evidencia, $request->boolean('publica'), $user);

        return back()->with('status', $request->boolean('publica') ? 'El cliente ya ve este archivo.' : 'Este archivo ya no lo ve el cliente.');
    }

    public function eliminarEvidencia(Request $request, OrdenServicioEvidencia $evidencia): RedirectResponse
    {
        $this->visible($request, $evidencia->orden);
        $user = $request->user();
        abort_unless((int) $evidencia->user_id === (int) $user->id || $user->can('st.asignar'), 403);

        $this->ordenes->eliminarEvidencia($evidencia, $user);

        return back()->with('status', 'Se eliminó el archivo.');
    }

    public function cancelar(Request $request, OrdenServicio $orden): RedirectResponse
    {
        $this->visible($request, $orden);
        $d = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:1000']], ['motivo.required' => 'Escribe por qué se cancela.']);

        $this->ordenes->cancelar($orden, $d['motivo'], $request->user(), $request->boolean('regresar_refacciones'));

        return back()->with('status', 'Se canceló la orden. El proceso terminó: solo falta devolver el equipo.');
    }

    private function visible(Request $request, OrdenServicio $orden): void
    {
        abort_unless($orden->visiblePara($request->user()), 403);
    }
}
