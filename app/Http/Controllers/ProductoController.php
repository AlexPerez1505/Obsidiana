<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConstruyeCatalogoEquipo;
use App\Models\Producto;
use App\Models\ProductoSerial;
use App\Services\Inventario\OperacionRechazada;
use App\Services\Inventario\ProductosDeInventario;
use App\Support\EdicionPropia;
use App\Support\GeneradorDeSeries;
use App\Support\PrecioVisible;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Productos del inventario. Las altas, la acumulación por modelo y el
 * manejo de cada unidad viven en ProductosDeInventario, compartido con la
 * API: aquí solo queda cómo se ve en pantalla.
 */
class ProductoController extends Controller
{
    use ConstruyeCatalogoEquipo;

    public function __construct(private ProductosDeInventario $productos)
    {
    }

    /**
     * Lista los productos del inventario.
     */
    public function index(Request $request): View
    {
        // Se trae también la entrada y el congreso de cada unidad: el modal
        // muestra la fecha de llegada y avisa si la pieza no está en el
        // almacén. Sin esto era una consulta por unidad.
        // Agrupados por tipo (laparoscopía, endoscopía…) y en orden
        // alfabético dentro de cada tipo: subtipo, marca y modelo.
        $query = Producto::query()->with('serialesDisponibles.entrada', 'serialesDisponibles.congress')
            ->orderByRaw("COALESCE(NULLIF(tipo_equipo, ''), 'ZZZ')")
            ->orderBy('subtipo')->orderBy('marca')->orderBy('modelo');

        $filters = $request->validate(ProductosDeInventario::REGLAS_FILTROS_CATALOGO + [
            'search' => ['nullable', 'string', 'max:255'],
            'ubicacion' => ['nullable', 'in:congreso'],
            'con_stock' => ['nullable', 'in:1'],
            'sin_precio' => ['nullable', 'in:1'],
        ]);
        // Solo quien ve precios puede filtrar por ellos.
        $vePrecios = \App\Support\PrecioVisible::para($request->user());
        if (! $vePrecios) {
            unset($filters['sin_precio']);
        }
        $this->productos->filtrar($query, $filters['search'] ?? null, $filters['ubicacion'] ?? null, $filters);
        if (($filters['con_stock'] ?? null) === '1') {
            $query->where('stock', '>', 0);
        }
        // Cuántos faltan de precio (sin cero ni vacío) antes de filtrar por eso.
        $sinPrecioQ = fn ($q) => $q->where(fn ($w) => $w->whereNull('precio')->orWhere('precio', '<=', 0));
        $sinPrecioTotal = $vePrecios ? $sinPrecioQ((clone $query)->reorder())->count() : 0;
        if (($filters['sin_precio'] ?? null) === '1') {
            $sinPrecioQ($query);
        }

        $tipo = trim((string) $request->get('tipo', ''));
        $porTipo = (clone $query)->reorder()->selectRaw("COALESCE(NULLIF(tipo_equipo, ''), 'Sin tipo') as tipo, COUNT(*) as n")
            ->groupBy('tipo')->orderBy('tipo')->pluck('n', 'tipo');

        /*
        | Dos vistas. Al entrar: solo las categorías. La lista (barra,
        | paquetes y tabla) sale al abrir una categoría, "Todos los
        | productos", o en cuanto hay búsqueda, filtros o una página.
        */
        $vistaLista = $tipo !== ''
            || $request->query('ver') === 'todos'
            || $request->has('page')
            || collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty();

        if (! $vistaLista) {
            return view('structure.gestion_Inventario.productos.index', [
                'vistaLista' => false,
                'productos' => null,
                'filters' => $filters + ['tipo' => ''],
                'porTipo' => $porTipo,
                'tarjetasTipo' => $this->tarjetasPorTipo(clone $query, $porTipo),
                'paquetesPorTipo' => collect(),
                'enCongreso' => 0,
                'catalogo' => [],
                'vePrecios' => $vePrecios,
                'sinPrecio' => $sinPrecioTotal,
            ]);
        }

        if ($tipo !== '') {
            $tipo === 'Sin tipo'
                ? $query->where(fn ($w) => $w->whereNull('tipo_equipo')->orWhere('tipo_equipo', ''))
                : $query->where('tipo_equipo', $tipo);
        }

        // Cada tarjeta muestra lo que hay en stock y lo que ya se vendió. Va
        // aquí y no arriba: la misma consulta se agrupa por categoría.
        $productos = $query->withCount(['seriales as vendidos_count' => fn ($q) => $q->where('vendido', true)])
            ->paginate(50)->withQueryString();

        // Los paquetes, agrupados por el tipo que más traen, con su
        // contenido. Dentro de una categoría, solo los de esa categoría.
        $paquetes = \App\Models\Paquete::with(['productos', 'equipos'])->orderBy('nombre')->get()
            ->groupBy(fn ($p) => $p->tipoPrincipal())->sortKeys();
        if ($tipo !== '') {
            $paquetes = $paquetes->filter(fn ($lista, $t) => mb_strtoupper((string) $t) === mb_strtoupper($tipo));
        }
        if (($filters['sin_precio'] ?? null) === '1') {
            $paquetes = $paquetes->map(fn ($lista) => $lista->filter(fn ($p) => (float) $p->precio <= 0 && $p->precioCalculado() <= 0)->values())
                ->filter(fn ($lista) => $lista->isNotEmpty());
        }
        // El aviso cuenta los de esta categoría (o todos).
        $sinPrecioVista = $vePrecios && $tipo !== '' ? $sinPrecioQ((clone $query)->reorder())->count() : $sinPrecioTotal;

        return view('structure.gestion_Inventario.productos.index', [
            'vistaLista' => true,
            'productos' => $productos,
            'filters' => $filters + ['tipo' => $tipo],
            'catalogo' => $this->catalogoEquipo(),
            'enCongreso' => $this->productos->piezasEnCongreso(),
            'porTipo' => $porTipo,
            'tarjetasTipo' => collect(),
            'paquetesPorTipo' => $paquetes,
            'vePrecios' => $vePrecios,
            'sinPrecio' => $sinPrecioVista,
        ]);
    }

    /**
     * Muestra el formulario de creación de producto.
     */
    public function create(): View
    {
        return view('structure.gestion_Inventario.productos.create', [
            'productoOptions' => $this->productos->opciones(),
            'catalogo' => $this->catalogoEquipo(),
        ]);
    }

    /**
     * Guarda un nuevo producto. Si el modelo ya existe en el inventario,
     * las unidades nuevas se agregan a la fila que ya hay.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $resultado = $this->productos->registrar($data, $request->input('series_texto', ''), $request->file('imagen'));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('inventory.productos.index')->with('status', $resultado['mensaje']);
    }

    /**
     * Muestra el formulario de edición de producto.
     *
     * Entra quien puede editar el producto, y también quien registró piezas
     * de él hace menos de EdicionPropia::HORAS horas: aunque el producto no
     * sea suyo, sí puede corregir las piezas que él capturó.
     */
    public function edit(Request $request, Producto $producto): View
    {
        $user = $request->user();
        $seriales = $producto->seriales()->with(['entrada', 'ventaItem.venta.customer'])->orderByDesc('id')->get();

        $puedeProducto = EdicionPropia::puedeEditarProducto($user, $producto);

        abort_unless(
            $puedeProducto
            || $seriales->contains(fn ($s) => EdicionPropia::puedeEditarPieza($user, $s) || EdicionPropia::puedeEliminarPieza($user, $s)),
            403,
            EdicionPropia::mensaje('editar')
        );

        // De dónde vino: ?return_to, lo que traía el formulario si falló la
        // validación, o la pantalla anterior (con sus filtros y página).
        $volverUrl = url($this->conAncla($this->rutaDeRegreso($request, $producto) ?? route('inventory.productos.index', [], false), $producto));

        return view('structure.gestion_Inventario.productos.edit', [
            'producto' => $producto,
            'seriales' => $seriales,
            'puedeProducto' => $puedeProducto,
            'puedeAgregar' => EdicionPropia::puedeAgregarPiezas($user, $producto),
            'vencePlazo' => EdicionPropia::venceEn($user, $producto->created_by, $producto->created_at),
            'productoOptions' => $this->productos->opciones(),
            'catalogo' => $this->catalogoEquipo(),
            'volverUrl' => $volverUrl,
        ]);
    }

    /**
     * Actualiza los datos generales de un producto existente. El stock y
     * los números de serie se manejan aparte, unidad por unidad.
     */
    public function update(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEditarProducto($request->user(), $producto), 403, EdicionPropia::mensaje('editar'));

        $data = $this->validated($request);

        $this->productos->actualizar($producto, $data, $request->file('imagen'));

        $regreso = $this->rutaSegura($request->input('return_to'));

        return redirect()->to(url($this->conAncla($regreso ?? route('inventory.productos.index', [], false), $producto)))
            ->with('status', 'Producto actualizado correctamente.');
    }

    /**
     * La pantalla a la que se regresa al guardar o cancelar la edición:
     * solo rutas de este mismo sitio y nunca la propia pantalla de edición.
     */
    private function rutaDeRegreso(Request $request, Producto $producto): ?string
    {
        foreach ([$request->query('return_to'), $request->old('return_to')] as $c) {
            if ($ruta = $this->rutaSegura($c)) {
                return $ruta;
            }
        }

        $referer = (string) $request->headers->get('referer');
        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            $ruta = (parse_url($referer, PHP_URL_PATH) ?: '/').(($q = parse_url($referer, PHP_URL_QUERY)) ? '?'.$q : '');
            $editar = route('inventory.productos.edit', $producto, false);
            if (! str_starts_with($ruta, $editar)) {
                return $this->rutaSegura($ruta);
            }
        }

        return null;
    }

    /**
     * En la lista de productos se regresa a la tarjeta que se editó
     * (#producto-24), no al principio de la página.
     */
    private function conAncla(string $ruta, Producto $producto): string
    {
        $ruta = strtok($ruta, '#');
        $lista = route('inventory.productos.index', [], false);

        return parse_url($ruta, PHP_URL_PATH) === $lista ? $ruta.'#producto-'.$producto->id : $ruta;
    }

    /** Una ruta relativa de este sitio ("/gestion-inventario/..."), o null. */
    private function rutaSegura(mixed $ruta): ?string
    {
        return is_string($ruta) && str_starts_with($ruta, '/') && ! str_starts_with($ruta, '//') && ! str_contains($ruta, '\\')
            ? $ruta
            : null;
    }

    /**
     * Muestra u oculta el producto en la tienda en línea. Es un dato del
     * producto, así que lo cambia quien puede editarlo.
     */
    public function tienda(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEditarProducto($request->user(), $producto), 403, EdicionPropia::mensaje('editar'));

        $data = $request->validate(['en_tienda' => ['required', 'boolean']]);

        $producto->update(['en_tienda' => (bool) $data['en_tienda']]);

        $nombre = $producto->nombreVisible();

        return back()->with('status', $producto->en_tienda
            ? "{$nombre} ya se muestra en la página web."
            : "{$nombre} se ocultó de la página web.");
    }

    /**
     * Elimina un producto.
     */
    public function destroy(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEliminarProducto($request->user(), $producto), 403, EdicionPropia::mensaje('eliminar'));

        $producto->delete();

        return redirect()->route('inventory.productos.index')->with('status', 'Producto eliminado correctamente.');
    }

    /**
     * Agrega unidades (con o sin serial) a un producto ya existente, desde
     * la pantalla de edición.
     */
    public function agregarSeriales(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeAgregarPiezas($request->user(), $producto), 403, EdicionPropia::mensaje('agregar piezas a'));

        $data = $request->validate(ProductosDeInventario::REGLAS_AGREGAR_UNIDADES);

        try {
            $this->productos->agregarUnidades($producto, (int) $data['cantidad'], $data['series_texto'] ?? '');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', "Se agregaron {$data['cantidad']} unidad(es) al inventario.");
    }

    /**
     * Quita del inventario una unidad que nunca se llegó a vender (por
     * ejemplo, si se dio de alta por error) o cuya venta ya no existe.
     */
    public function eliminarSerial(Request $request, ProductoSerial $serial): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEliminarPieza($request->user(), $serial), 403, EdicionPropia::mensaje('eliminar'));

        try {
            $this->productos->eliminarSerial($serial, $request->user());
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return back()->with('status', 'Pieza eliminada del inventario.');
    }

    /**
     * Regresa a stock una unidad que quedó como vendida pero cuya venta ya
     * no existe o se canceló.
     */
    public function regresarSerialAStock(Request $request, ProductoSerial $serial): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEditarPieza($request->user(), $serial)
            || EdicionPropia::puedeEliminarPieza($request->user(), $serial), 403, EdicionPropia::mensaje('editar'));

        try {
            $this->productos->regresarAStock($serial, $request->user());
        } catch (OperacionRechazada $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return back()->with('status', 'La pieza '.($serial->codigo ?: $serial->no_serie).' regresó a stock.');
    }

    /**
     * Si ese modelo ya está registrado, se manda lo que ya se sabe de él
     * (precio, descripción...) para autocompletar el alta. El
     * stock y el número de serie no se tocan: son propios de cada unidad.
     */
    public function buscarPorModelo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'equipment_model_id' => ['required', 'exists:equipment_models,id'],
        ]);

        $producto = $this->productos->porModelo((int) $data['equipment_model_id']);

        if (! $producto) {
            return response()->json(['existe' => false]);
        }

        /*
        | El precio solo viaja si a quien pregunta le toca verlo. Esconder
        | el campo en el formulario no bastaría: la respuesta de este
        | endpoint se lee desde las herramientas del navegador.
        */
        $vePrecio = PrecioVisible::para($request->user());

        return response()->json([
            'existe' => true,
            've_precio' => $vePrecio,
            'tiene_precio' => $producto->precio !== null,
            'precio' => $vePrecio && $producto->precio !== null ? (float) $producto->precio : null,
            'precio_texto' => PrecioVisible::texto($producto, $request->user()),
            'descripcion' => $producto->descripcion,
            'referencia' => $producto->referencia,
            'imagen' => $producto->imagen_path ? asset('storage/'.$producto->imagen_path) : null,
            'imagen_path' => $producto->imagen_path,
            'stock_actual' => (int) $producto->stock,
            'es_serializado' => (bool) $producto->es_serializado,
            'no_serie_sugerido' => $this->productos->siguienteSerial($producto),
        ]);
    }

    /**
     * Ficha del producto: el kardex.
     *
     * Responde de un vistazo las tres preguntas de almacén: qué entró,
     * cuándo entró y cuánto hay hoy.
     */
    public function show(Request $request, Producto $producto): View
    {
        $kardex = $this->productos->kardex($producto);

        // Solo aceptamos rutas internas relativas para evitar redirecciones
        // externas. Si no viene de un contexto concreto, vuelve al catálogo.
        // De dónde vino: ?return_to, lo que traía el formulario si falló la
        // validación, o la pantalla anterior (con sus filtros y página).
        $volverUrl = url($this->conAncla($this->rutaDeRegreso($request, $producto) ?? route('inventory.productos.index', [], false), $producto));

        // "También en esta categoría": los de más stock del mismo tipo.
        $relacionados = Producto::query()
            ->where('id', '<>', $producto->id)
            ->when($producto->tipo_equipo, fn ($q) => $q->where('tipo_equipo', $producto->tipo_equipo))
            ->orderByDesc('stock')->orderBy('subtipo')
            ->limit(8)
            ->get();

        return view('structure.gestion_Inventario.productos.show', [
            'producto' => $producto,
            'piezas' => $kardex['piezas'],
            'movimientos' => $kardex['movimientos'],
            'conteos' => $kardex['conteos'],
            'volverUrl' => $volverUrl,
            'relacionados' => $relacionados,
            'enCongresoProducto' => $kardex['piezas']->where('vendido', false)->whereNotNull('congress_id')->count(),
        ]);
    }

    /**
     * Arma series propias para equipo que no trae serial de fábrica.
     *
     * La serie se construye con el catálogo elegido (subtipo, marca y
     * modelo; el tipo ya no va al frente) más un consecutivo que no choque.
     */
    public function generarSeries(Request $request): JsonResponse
    {
        $data = $request->validate(ProductosDeInventario::REGLAS_GENERAR_SERIES);

        $prefijo = GeneradorDeSeries::prefijo(
            $data['equipment_type_id'] ?? null,
            $data['subtype_id'] ?? null,
            $data['brand_id'] ?? null,
            $data['equipment_model_id'] ?? null,
        );

        // Solo para enseñar en el botón cuál sigue, sin apartar nada.
        if ($request->boolean('solo_ver')) {
            return response()->json([
                'prefijo' => $prefijo,
                'siguiente' => GeneradorDeSeries::siguiente($prefijo),
            ]);
        }

        $series = GeneradorDeSeries::generar($prefijo, (int) $data['cantidad'], [
            $data['equipment_type_id'] ?? null,
            $data['subtype_id'] ?? null,
            $data['brand_id'] ?? null,
            $data['equipment_model_id'] ?? null,
        ]);

        return response()->json([
            'prefijo' => $prefijo,
            'series' => $series,
        ]);
    }

    /**
     * Corrige el número de serie y las fotos de una pieza ya guardada.
     *
     * Ya no pide PIN ni contraseña: la puede corregir quien tiene permiso
     * de editar inventario, o quien la registró durante sus primeras
     * EdicionPropia::HORAS horas. Las fotos nuevas se suman a las que ya
     * tiene (hasta 3), no las reemplazan.
     */
    public function actualizarSerial(Request $request, ProductoSerial $serial): RedirectResponse
    {
        abort_unless(EdicionPropia::puedeEditarPieza($request->user(), $serial), 403, EdicionPropia::mensaje());

        $data = $request->validate(ProductosDeInventario::REGLAS_ACTUALIZAR_SERIAL);

        $fotos = array_values(array_filter([...($request->file('fotos') ?? []), $request->file('foto')]));

        // El modal de fotos no manda la serie: si no viene, se conserva.
        $serie = array_key_exists('no_serie', $data) ? $data['no_serie'] : $serial->no_serie;

        try {
            $this->productos->actualizarSerial($serial, $serie, $fotos, $data['quitar_fotos'] ?? []);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Unidad actualizada correctamente.');
    }

    /**
     * Guarda de una vez las series que se cambiaron en la tabla de piezas,
     * sin abrir una por una.
     */
    public function seriesEnLote(Request $request, Producto $producto): RedirectResponse
    {
        $data = $request->validate(ProductosDeInventario::REGLAS_SERIES_EN_LOTE);

        // Cada pieza se revisa por separado: puede que unas sean del
        // usuario (dentro de su plazo) y otras no.
        $ajenas = $producto->seriales()->whereIn('id', array_keys($data['series']))->get()
            ->reject(fn (ProductoSerial $s) => EdicionPropia::puedeEditarPieza($request->user(), $s));

        abort_if($ajenas->isNotEmpty(), 403, EdicionPropia::mensaje());

        try {
            $cambiadas = $this->productos->actualizarSeriesEnLote($producto, $data['series']);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('status', $cambiadas
            ? "Se guardaron {$cambiadas} número(s) de serie."
            : 'No había series nuevas que guardar.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate(ProductosDeInventario::reglas());

        // El formulario no dibuja el campo para quien no puede definir precios;
        // si aun así llegó uno, se descarta en vez de confiar en él.
        return ProductosDeInventario::filtrarPrecio($data, $request->user());
    }

    /**
     * Sugerencias del buscador de la barra (JSON): los primeros que
     * coinciden, con foto, para elegir sin salir de la pantalla.
     */
    public function sugerencias(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:120'],
            'tipo' => ['nullable', 'string', 'max:120'],
            'con_stock' => ['nullable', 'in:1'],
            'ubicacion' => ['nullable', 'in:congreso'],
        ]);

        $query = Producto::query();
        $this->productos->filtrar($query, $data['q'], $data['ubicacion'] ?? null);
        if (filled($data['tipo'] ?? null)) {
            $query->where('tipo_equipo', $data['tipo']);
        }
        if (($data['con_stock'] ?? null) === '1') {
            $query->where('stock', '>', 0);
        }

        $total = (clone $query)->count();
        $productos = $query->orderByDesc('stock')->orderBy('subtipo')->limit(8)
            ->get(['id', 'tipo_equipo', 'subtipo', 'marca', 'modelo', 'referencia', 'stock', 'imagen_path']);

        return response()->json([
            'total' => $total,
            'items' => $productos->map(fn (Producto $p) => [
                'nombre' => $p->nombreVisible(),
                'sub' => trim(($p->modelo ?: '').($p->marca ? ' · '.$p->marca : ''), ' ·'),
                'tipo' => $p->tipo_equipo ? \Illuminate\Support\Str::title(mb_strtolower($p->tipo_equipo)) : null,
                'stock' => $p->disponibles(),
                'img' => $p->imagen_path ? asset('storage/'.$p->imagen_path) : null,
                'url' => route('inventory.productos.show', ['producto' => $p, 'return_to' => $request->query('volver')]),
            ])->values(),
        ]);
    }

    /**
     * Una tarjeta por tipo de equipo: cuántos productos y piezas
     * disponibles hay (con los mismos filtros de búsqueda) y una foto que
     * lo represente. La foto es la del producto con más stock de ese tipo
     * que tenga imagen; se resuelve en una sola consulta, no una por tipo.
     *
     * @return \Illuminate\Support\Collection<int, array{tipo:string, productos:int, disponibles:int, imagen:?string}>
     */
    private function tarjetasPorTipo(\Illuminate\Database\Eloquent\Builder $query, \Illuminate\Support\Collection $porTipo): \Illuminate\Support\Collection
    {
        $tipoSql = "COALESCE(NULLIF(tipo_equipo, ''), 'Sin tipo')";

        $disponibles = (clone $query)->reorder()
            ->selectRaw("{$tipoSql} as tipo, SUM(stock) as piezas")
            ->groupBy('tipo')->pluck('piezas', 'tipo');

        $fotos = Producto::query()
            ->whereNotNull('imagen_path')->where('imagen_path', '<>', '')
            ->orderByDesc('stock')->orderBy('id')
            ->get(['id', 'tipo_equipo', 'imagen_path', 'stock'])
            ->groupBy(fn (Producto $p) => trim((string) $p->tipo_equipo) !== '' ? $p->tipo_equipo : 'Sin tipo')
            ->map(fn ($grupo) => $grupo->first()->imagen_path);

        return $porTipo->map(fn ($n, $tipo) => [
            'tipo' => (string) $tipo,
            'productos' => (int) $n,
            'disponibles' => (int) ($disponibles[$tipo] ?? 0),
            'imagen' => isset($fotos[$tipo]) ? asset('storage/'.$fotos[$tipo]) : null,
        ])->values();
    }
}
