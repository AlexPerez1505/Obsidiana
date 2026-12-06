@extends('layouts.dashboard')

@section('title', 'Entrada / Salida')
@section('page-title', 'Entrada / Salida')
@section('page-sub', 'Lo que llega con su evidencia; las salidas las genera Ventas')

@push('head')
    <style>
        /* Evita el salto inicial mientras se carga el diseño completo del listado. */
        /* Barra superior: buscador grande y tres botones del mismo tamaño. */
        .mv-barra { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
        .mv-buscador { position:relative; flex:1 1 auto; min-width:0; }
        .mv-buscador-lupa { position:absolute; left:14px; top:50%; width:18px; height:18px; color:var(--muted); transform:translateY(-50%); pointer-events:none; }
        .mv-barra .mv-buscador input[type="search"] { width:100%; height:46px; box-sizing:border-box; padding:0 76px 0 44px; border:1px solid var(--border); border-radius:14px;
                             background:var(--surface); color:var(--text); font:inherit; font-size:14.5px; outline:none; transition:border-color .15s, box-shadow .15s; }
        .mv-buscador input::-webkit-search-cancel-button { display:none; }
        .mv-barra .mv-buscador input[type="search"]:focus { border-color:var(--primary); box-shadow:0 0 0 4px var(--primary-soft); }
        .mv-buscador-x { position:absolute; right:42px; top:50%; display:grid; place-items:center; width:28px; height:28px; padding:0; border:0; border-radius:8px;
                         background:var(--surface-2); color:var(--muted); transform:translateY(-50%); cursor:pointer; }
        .mv-buscador-x:hover { color:var(--text); }
        .mv-buscador-x[hidden] { display:none; }
        .mv-buscador-x svg { width:14px; height:14px; }
        .mv-buscador-kbd { position:absolute; right:12px; top:50%; min-width:22px; height:22px; padding:0 6px; box-sizing:border-box; border:1px solid var(--border);
                           border-radius:6px; background:var(--surface-2); color:var(--muted); font:600 12px/20px ui-monospace,Consolas,monospace; text-align:center; transform:translateY(-50%); }
        .mv-buscador input:focus ~ .mv-buscador-kbd { display:none; }
        .mv-buscador input:focus ~ .mv-buscador-x { right:12px; }
        .mv-barra-acc { display:flex; gap:8px; flex:0 0 auto; }
        .mv-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:46px; padding:0 16px; border:1px solid var(--border); border-radius:14px;
                  background:var(--surface); color:var(--text); font:inherit; font-size:14px; font-weight:600; text-decoration:none; white-space:nowrap; cursor:pointer;
                  transition:border-color .15s, background .15s, color .15s; }
        .mv-btn:hover { border-color:var(--primary); color:var(--primary); }
        .mv-btn:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }
        .mv-btn svg { width:17px; height:17px; flex:0 0 auto; }
        .mv-btn--primario { border-color:var(--primary); background:var(--primary); color:#fff; }
        .mv-btn--primario:hover { background:var(--primary-strong); color:#fff; }
        .mv-bulk-print:disabled { color:var(--muted); cursor:not-allowed; opacity:.75; }
        .mv-bulk-print:disabled:hover { border-color:var(--border); color:var(--muted); }
        .mv-bulk-print b { display:inline-grid; place-items:center; min-width:22px; height:22px; padding:0 6px; box-sizing:border-box; border-radius:999px;
                           background:var(--surface-2); color:var(--muted); font-size:12px; }
        .mv-bulk-print.is-ready { border-color:var(--primary); background:var(--primary-soft); color:var(--primary); }
        .mv-bulk-print.is-ready b { background:var(--primary); color:#fff; }

        /* Resultados mientras se escribe */
        .mv-sug { position:absolute; z-index:60; top:calc(100% + 6px); left:0; right:0; max-height:min(440px, 70vh); overflow-y:auto; padding:6px;
                  border:1px solid var(--border); border-radius:16px; background:var(--surface); box-shadow:0 18px 40px -12px rgba(15,23,42,.28); }
        .mv-sug[hidden] { display:none; }
        .mv-sug-t { margin:6px 10px 4px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
        .mv-sug a { display:flex; align-items:center; gap:12px; padding:9px 10px; border-radius:11px; color:var(--text); text-decoration:none; }
        .mv-sug a:hover, .mv-sug a[aria-selected="true"] { background:var(--surface-2); }
        .mv-sug-ico { display:grid; place-items:center; flex:0 0 auto; width:36px; height:36px; border-radius:10px; background:var(--primary-soft); color:var(--primary); }
        .mv-sug-ico svg { width:18px; height:18px; }
        .mv-sug-txt { flex:1; min-width:0; }
        .mv-sug-txt b { display:flex; gap:8px; align-items:baseline; font-family:ui-monospace,Consolas,monospace; font-size:13.5px; }
        .mv-sug-txt b i { overflow:hidden; color:var(--muted); font-style:normal; font-weight:500; text-overflow:ellipsis; white-space:nowrap; }
        .mv-sug-txt small { display:block; overflow:hidden; color:var(--muted); font-size:12.5px; text-overflow:ellipsis; white-space:nowrap; }
        .mv-sug mark { padding:0 1px; border-radius:3px; background:color-mix(in srgb, var(--primary) 22%, transparent); color:inherit; }
        .mv-sug-est { flex:0 0 auto; padding:3px 9px; border-radius:999px; background:var(--green-soft); color:var(--green); font-size:11.5px; font-weight:700; }
        .mv-sug-est.vendida { background:var(--surface-2); color:var(--muted); }
        .mv-sug-pie { display:flex; align-items:center; gap:8px; width:100%; margin-top:4px; padding:10px; border:0; border-top:1px solid var(--border);
                      border-radius:0 0 11px 11px; background:none; color:var(--primary); font:inherit; font-size:13px; font-weight:600; text-align:left; cursor:pointer; }
        .mv-sug-pie:hover { background:var(--primary-soft); }
        .mv-sug-nada { margin:0; padding:16px 12px; color:var(--muted); font-size:13px; text-align:center; }

        /* Piezas de cada movimiento: etiqueta y serie siempre a la vista. */
        .mv-piezas { display:flex; flex-wrap:wrap; gap:5px; margin-top:6px; }
        .mv-pieza { display:inline-flex; align-items:center; gap:6px; max-width:100%; padding:2px 8px; border:1px solid var(--border); border-radius:7px;
                    background:var(--surface-2); font-family:ui-monospace,Consolas,monospace; font-size:11.5px; line-height:1.5; }
        .mv-pieza b { color:var(--text); font-weight:700; }
        .mv-pieza i { overflow:hidden; color:var(--muted); font-style:normal; text-overflow:ellipsis; white-space:nowrap; }
        .mv-pieza.es-buscada { border-color:var(--primary); background:var(--primary-soft); }
        .mv-pieza--mas { color:var(--muted); font-weight:700; cursor:help; }
        /* Estado de cada pieza: verde en stock, azul vendida, naranja en proceso, gris de baja. */
        .mv-pieza-punto { width:7px; height:7px; flex:none; border-radius:50%; background:var(--muted); }
        .mv-pieza-punto.stock, .mv-est.stock::before { background:#16a34a; }
        .mv-pieza-punto.vendida, .mv-est.vendida::before { background:#2563eb; }
        .mv-pieza-punto.proceso, .mv-est.proceso::before { background:#ea580c; }
        .mv-pieza-punto.baja, .mv-est.baja::before { background:#94a3b8; }
        .mv-estados { display:flex; flex-direction:column; align-items:flex-start; gap:5px; }
        .mv-est { display:inline-flex; align-items:center; gap:7px; padding:3px 10px; border-radius:999px; font-size:12.5px; font-weight:700;
                  white-space:nowrap; border:1px solid transparent; }
        .mv-est::before { content:""; width:8px; height:8px; border-radius:50%; }
        .mv-est.stock { background:rgba(22,163,74,.1); color:#15803d; border-color:rgba(22,163,74,.25); }
        .mv-est.vendida { background:rgba(37,99,235,.08); color:#1d4ed8; border-color:rgba(37,99,235,.22); }
        .mv-est.proceso { background:rgba(234,88,12,.08); color:#c2410c; border-color:rgba(234,88,12,.22); }
        .mv-est.baja { background:var(--surface-2); color:var(--muted); border-color:var(--border); }
        [data-theme="dark"] .mv-est.stock { color:#4ade80; }
        [data-theme="dark"] .mv-est.vendida { color:#93c5fd; }
        [data-theme="dark"] .mv-est.proceso { color:#fdba74; }
        .mv-est-nada { color:var(--muted); font-size:12.5px; }
        @media (max-width:760px) {
            .mv-barra { flex-wrap:wrap; }
            .mv-buscador { flex-basis:100%; }
            .mv-barra-acc { width:100%; }
            .mv-barra-acc .mv-btn { flex:1; padding:0 10px; }
            .mv-buscador-kbd { display:none; }
            .mv-buscador-x { right:12px; }
        }
        @media (max-width:420px) { .mv-barra-acc .mv-btn span { display:none; } }
        .mv-table-wrap { overflow:hidden; }
        .mv-table { width:100%; min-width:980px; border-collapse:collapse; }
        .badge--muted { background:var(--surface-2); color:var(--muted); border-color:transparent; }
        .mv-inline-error { margin:12px 0; padding:12px 14px; border:1px solid var(--danger); border-radius:10px; color:var(--danger); background:var(--danger-soft); }
        @media (max-width:700px) {
        }
    </style>
@endpush

@section('content')
    @php
        // Se recorre una sola vez: los mismos datos alimentan la tabla y las tarjetas.
        $filas = collect($movements->items())->map(function ($m) {
            /*
            | El tipo que se muestra no siempre es el de la base: una salida
            | que todavía no se entrega se ve como "Vendido", porque el stock
            | ya bajó pero el equipo sigue en el almacén. Pasa a "Salida"
            | cuando se firma su orden de salida.
            */
            $tipo = $m->tipoVista();

            $series = $m->seriales->pluck('no_serie')->filter()->values();
            // Etiqueta MB- y serie de cada pieza; en una salida, las que se vendieron.
            $piezas = ($m->movement_type === \App\Models\InventoryMovement::TYPE_ENTRY ? $m->seriales : $m->unidadesRelacionadas())
                ->map(fn ($p) => [
                    'etiqueta' => $p->codigo,
                    'serie' => $p->no_serie,
                    // Dónde está hoy la pieza: en stock, vendida, en proceso o de baja.
                    'estado' => $p->vendido ? 'vendida'
                        : ($p->vendible() ? 'stock' : ($p->estado === 'baja' ? 'baja' : 'proceso')),
                    'estadoLabel' => $p->vendido ? 'Vendida'
                        : ($p->vendible() ? 'En stock' : $p->estadoLabel()),
                ])->values();
            $producto = $m->producto();
            $nombreEquipo = $producto
                ? trim(collect([$producto->subtipo, $producto->marca, $producto->modelo])->filter()->implode(' '))
                : '';

            return [
                'modelo' => $m,
                'tipo' => $tipo,
                'tipoLabel' => $m->tipoVistaLabel(),
                'condicion' => $m->condicion ?: 'nuevo',
                'almacen' => $m->warehouse ?: 'Sin almacén',
                'quien' => $m->creator?->name ?: 'Sin registrar',
                'fecha' => $m->movement_date?->format('Y-m-d') ?? '',
                'fechaVista' => $m->movement_date?->format('d/m/Y') ?? '—',
                'nombre' => $nombreEquipo ?: ($m->item_name ?: 'Sin nombre'),
                'imagen' => $producto?->imagen_path ? asset('storage/'.$producto->imagen_path) : null,
                'series' => $series,
                'piezas' => $piezas,
                // Resumen para la columna Estado: "1 en stock", "2 vendidas"...
                'estados' => $piezas->groupBy('estado')->map(fn ($g, $estado) => [
                    'estado' => $estado,
                    'n' => $g->count(),
                    'texto' => match ($estado) {
                        'stock' => 'en stock',
                        'vendida' => $g->count() === 1 ? 'vendida' : 'vendidas',
                        'baja' => 'de baja',
                        // "en ingeniería", "en hojalatería"; "recibido" y "en revisión" tal cual.
                        default => $g->pluck('estadoLabel')->unique()
                            ->map(fn ($l) => preg_match('/^(en |recibid)/u', mb_strtolower($l)) ? mb_strtolower($l) : 'en '.mb_strtolower($l))
                            ->implode(' / '),
                    },
                ])->sortBy(fn ($e) => ['stock' => 0, 'proceso' => 1, 'vendida' => 2, 'baja' => 3][$e['estado']] ?? 9)->values(),
                // En la tabla no caben 5 series completas: se ven las dos
                // primeras y el total; la lista completa queda en el tooltip.
                'seriesVista' => $series->count() <= 2
                    ? $series->implode(', ')
                    : $series->take(2)->implode(', ').'… (+'.($series->count() - 2).')',
            ];
        });

        $buscado = mb_strtolower(trim($filters['search'] ?? ''));
        $almacenes = $opcionesAlmacenes;
        $quienes = $opcionesQuienes;

        // Cómo se pinta cada tipo de movimiento. "Vendido" va en ámbar: no es
        // una salida todavía, es un pendiente de entrega.
        $tono = [
            'entrada' => 'badge--ok',
            'vendido' => 'badge--warn',
            'salida' => 'badge--danger',
            'cancelada' => 'badge--muted',
            'transferencia' => 'badge--info',
        ];

        $datos = function (array $fila) {
            return [
                'data-buscar' => mb_strtolower($fila['modelo']->folio.' '.$fila['nombre'].' '.$fila['almacen'].' '.$fila['quien'].' '.$fila['piezas']->map(fn ($p) => $p['etiqueta'].' '.$p['serie'])->implode(' ')),
                'data-tipo' => $fila['tipo'],
                'data-almacen' => $fila['almacen'],
                'data-condicion' => $fila['condicion'],
                'data-quien' => $fila['quien'],
                'data-fecha' => $fila['fecha'],
            ];
        };
    @endphp

    <div class="mv-barra">
        {{-- Buscador: etiqueta, serie, equipo, folio, cliente... de piezas
             vendidas o no. Mientras escribes salen las piezas; Enter filtra la lista. --}}
        <div class="mv-buscador" data-buscador>
            <svg class="mv-buscador-lupa" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" id="fBuscar" name="search" form="filtrosMovimientos" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Busca por etiqueta, serie, equipo, marca o folio" autocomplete="off" data-no-mayus
                   role="combobox" aria-expanded="false" aria-controls="mvSugerencias" aria-autocomplete="list">
            <button type="button" class="mv-buscador-x" data-buscar-limpiar aria-label="Borrar búsqueda" @if (blank($filters['search'] ?? null)) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <kbd class="mv-buscador-kbd" title="Atajo para buscar">/</kbd>
            <div class="mv-sug" id="mvSugerencias" role="listbox" data-sugerencias hidden></div>
        </div>

        <div class="mv-barra-acc">
            {{-- Status del equipo con la pistola, la cámara o tecleando la etiqueta. --}}
            <button type="button" class="mv-btn" data-scan-abrir title="También puedes disparar la pistola en cualquier momento">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="12" x2="17" y2="12"/></svg>
                <span>Escanear</span>
            </button>
            <button type="button" class="mv-btn mv-bulk-print" id="mvEtiquetas" disabled title="Marca una o varias entradas para imprimir sus etiquetas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Etiquetas</span><b id="mvEtqN">0</b>
            </button>
            @can('inventario.registrar')
            <a href="{{ route('inventory.movimientos.create') }}" class="mv-btn mv-btn--primario">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Nueva entrada</span>
            </a>
            @endcan
        </div>
    </div>

    {{-- ===================== Métricas ===================== --}}
    {{-- Cada tarjeta deja en la lista lo que dice; las gráficas salen de los movimientos reales. --}}
    @php
        $inicioMes = now()->startOfMonth()->format('Y-m-d');
        $soloEntradasMes = ($filters['movement_types'] ?? []) === ['entrada'] && ($filters['desde'] ?? null) === $inicioMes;
        $pctUsadas = \App\Support\KpiSerie::pct($kpis['piezas_usadas'], $resumen['piezas']);
        $pctProceso = \App\Support\KpiSerie::pct($resumen['en_proceso'], $resumen['piezas']);
    @endphp
    <div class="kpi-row">
        <x-ui.kpi :value="$resumen['movimientos']" label="Movimientos registrados" color="blue" grafica="barras" :serie="$kpis['movimientos']"
                  :href="route('inventory.movimientos.index')" titulo="Ver todos los movimientos, sin filtros">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$resumen['entradas_mes']" label="Entradas este mes" color="green" grafica="barras" :serie="$kpis['entradas']"
                  :href="route('inventory.movimientos.index', ['movement_types' => ['entrada'], 'desde' => $inicioMes])"
                  :href-quitar="route('inventory.movimientos.index')" :activo="$soloEntradasMes"
                  :titulo="$soloEntradasMes ? 'Quitar el filtro y ver todo' : 'Ver solo las entradas de este mes'">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$resumen['piezas']" :label="'Piezas en inventario · '.$pctUsadas.'% usadas'" color="blue" grafica="dona"
                  :pct="$pctUsadas" :leyenda-num="$resumen['piezas'] - $kpis['piezas_usadas']" leyenda="nuevas">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$resumen['en_proceso']" :label="'En proceso, sin poder venderse · '.$pctProceso.'% del inventario'" color="amber" grafica="dona"
                  :pct="$pctProceso" :leyenda-num="$resumen['piezas'] - $resumen['en_proceso']" leyenda="vendibles"
                  :href="route('inventory.procesos.index')" titulo="Ver las piezas en proceso">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></x-slot:icon>
        </x-ui.kpi>
    </div>

    {{-- ===================== Búsqueda y filtros ===================== --}}
    <form method="GET" id="filtrosMovimientos" data-live="off" class="f-toolbar">
        <input type="hidden" name="estado" id="fEstado" value="{{ $filters['estado'] ?? '' }}">
        <div class="mv-filter-row">
        {{-- Catálogo del equipo en una sola fila de selectores compactos:
             el texto del label queda oculto a la vista (lo usan los lectores
             de pantalla y los chips), y se aplica en cuanto se elige. --}}
        <div class="flt" data-flt>
            <button type="button" class="flt-btn" data-flt-toggle aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                <span class="flt-heading"><strong>Filtros avanzados</strong><small>Refina la búsqueda de movimientos en el inventario</small></span>
                <span class="flt-count" data-flt-count hidden>0</span>
                <span class="flt-chevron">⌄</span>
            </button>

            <div class="flt-panel" data-flt-panel hidden>
                <div class="mov-cat">
                    @include('partials.inventario-filtros-catalogo')
                    @php($movTypesSeleccionados = $filters['movement_types'] ?? [])
                    <details class="flt-state-box">
                        <summary>
                            <span class="flt-state-title">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                            Estado
                            </span>
                            <span class="flt-state-chevron">⌄</span>
                        </summary>
                        <div class="flt-state-options">
                            @foreach ([
                                'entrada' => 'Entradas',
                                'vendido' => 'Vendidas sin entregar',
                                'salida' => 'Salidas entregadas',
                                'transferencia' => 'Transferencias',
                            ] as $valor => $texto)
                                <label class="flt-opt">
                                    <span class="flt-opt-txt">{{ $texto }}</span>
                                    <input type="checkbox" data-f="tipo" name="movement_types[]" value="{{ $valor }}" @checked(in_array($valor, $movTypesSeleccionados, true))>
                                </label>
                            @endforeach
                        </div>
                    </details>
                    <div class="flt-group flt-date-group">
                        <h4>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M16 2.5v4M8 2.5v4M3 9h18"/></svg>
                            Rango de fechas
                        </h4>
                        <div class="flt-fechas">
                            <label class="flt-date-input">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M16 2.5v4M8 2.5v4M3 9h18"/></svg>
                                <input type="date" data-f="desde" name="desde" value="{{ $filters['desde'] ?? '' }}" aria-label="Fecha del movimiento">
                            </label>
                        </div>
                    </div>
                    @php($condicionesSeleccionadas = $filters['condiciones'] ?? [])
                    <label class="inv-filter-field flt-condition-field">
                        <span class="inv-filter-label">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                            Condición
                        </span>
                        <select id="mov-condicion-filtro" aria-label="Condición">
                            <option value="" @selected(empty($condicionesSeleccionadas))>Todas las condiciones</option>
                            <option value="nuevo" @selected(in_array('nuevo', $condicionesSeleccionadas, true))>Equipo nuevo</option>
                            <option value="usado" @selected(in_array('usado', $condicionesSeleccionadas, true))>Equipo usado</option>
                        </select>
                    </label>
                    <div class="flt-actions">
                        <button type="submit" class="btn flt-apply">Aplicar filtros</button>
                        <button type="button" class="btn flt-clear" data-limpiar-filtros>Limpiar</button>
                    </div>
                </div>
                <div class="flt-group legacy-movement-types-group" hidden>
                    <h4 class="legacy-movement-types">Tipo de movimiento</h4>
                    {{-- "Vendidas sin entregar" es la lista que le sirve a
                         almacén: ya se vendieron, pero el equipo sigue aquí. --}}
                    @foreach ([
                        'entrada' => 'Entradas',
                        'vendido' => 'Vendidas sin entregar',
                        'salida' => 'Salidas entregadas',
                        'transferencia' => 'Transferencias',
                    ] as $valor => $texto)
                        <label class="flt-opt">
                            <span class="flt-opt-txt">{{ $texto }}</span>
                            {{-- Los estados se muestran dentro del desplegable Estado. --}}
                        </label>
                    @endforeach
                </div>

                <div class="flt-group">
                    <h4>Condición</h4>
                </div>
                @if ($almacenes->count() > 1)
                    <div class="flt-group">
                        <h4>Almacén</h4>
                        @foreach ($almacenes as $almacen)
                            <label class="flt-opt">
                                <span class="flt-opt-txt">{{ $almacen }}</span>
                                <input type="checkbox" data-f="almacen" name="almacenes[]" value="{{ $almacen }}" @checked(in_array($almacen, $filters['almacenes'] ?? []))>
                            </label>
                        @endforeach
                    </div>
                @endif

                @if ($quienes->count() > 1)
                    <div class="flt-group">
                        <h4>Registró</h4>
                        @foreach ($quienes as $quien)
                            <label class="flt-opt">
                                <span class="flt-opt-txt">{{ $quien }}</span>
                                <input type="checkbox" data-f="quien" name="quienes[]" value="{{ $quien }}" @checked(in_array($quien, $filters['quienes'] ?? []))>
                            </label>
                        @endforeach
                    </div>
                @endif

            </div>
        </div>

        {{-- Accesos rápidos: lo que entra / lo que sale --}}
        <div class="flt-toggles" role="group" aria-label="Tipo de movimiento">
            <button type="button" @class(['flt-tgl', 'is-on' => ($filters['estado'] ?? '') === 'entrada']) data-f="estado" data-valor="entrada" title="Ver solo entradas" aria-pressed="{{ ($filters['estado'] ?? '') === 'entrada' ? 'true' : 'false' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
            </button>
            <button type="button" @class(['flt-tgl', 'is-on' => ($filters['estado'] ?? '') === 'salida']) data-f="estado" data-valor="salida" title="Ver solo salidas" aria-pressed="{{ ($filters['estado'] ?? '') === 'salida' ? 'true' : 'false' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
            </button>
        </div>

        <button type="button" class="flt-btn flt-btn--icon" id="fLimpiar" title="Limpiar todos los filtros" aria-label="Limpiar filtros">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 3H2l8 9.46V19l4 2v-8.54"/><line x1="16" y1="5" x2="22" y2="11"/><line x1="22" y1="5" x2="16" y2="11"/></svg>
        </button>
        </div>

    </form>

    <div class="flt-chips" id="fChips" hidden></div>

    {{-- ===================== Vista lista ===================== --}}
    <div class="mv-list-shell">
    <div class="card" data-view-list style="overflow-x:auto; padding:0;">
        <table class="mv-table">
            <thead>
                <tr>
                    <th class="mv-select-col"><input type="checkbox" id="mvEtqTodas" aria-label="Seleccionar todas las entradas visibles"></th>
                    <th>Movimiento</th>
                    <th>Equipo</th>
                    <th>Cantidad</th>
                    <th>Estado</th>
                    <th>Almacén</th>
                    <th>Registró</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($filas->isNotEmpty()): ?>
                    <?php foreach ($filas as $fila): ?>
                    <?php $m = $fila['modelo']; ?>

                    {{-- Toda la fila abre el detalle del movimiento: ahí está
                         todo lo registrado (unidades, evidencia de cada una,
                         firma). Antes había que buscar "Ver detalle" en el
                         menú de tres puntos. --}}
                    <tr class="f-row mv-clic" tabindex="0" role="link"
                        aria-label="Ver detalle de {{ $m->folio }}"
                        data-ver="{{ route('inventory.movimientos.show', $m) }}"
                        @foreach ($datos($fila) as $attr => $valor) {{ $attr }}="{{ $valor }}" @endforeach>
                        <td>
                            @if ($fila['tipo'] === 'entrada')
                                <input type="checkbox" class="mv-etq" value="{{ $m->id }}" aria-label="Seleccionar {{ $m->folio }}">
                            @endif
                        </td>
                        <td>
                            <div class="cell-id">
                                <span class="mv-ico {{ $fila['tipo'] }}">
                                    @if ($fila['tipo'] === 'entrada')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                                    @elseif ($fila['tipo'] === 'salida')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
                                    @elseif ($fila['tipo'] === 'vendido')
                                        {{-- Vendido pero sin salir: reloj, es un pendiente. --}}
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    @else
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M8 21H3v-5"/><path d="M21 3 3 21"/></svg>
                                    @endif
                                </span>
                                <div style="min-width:0;">
                                    <div class="t">{{ $m->folio }}</div>
                                    <div class="s">
                                        {{ $fila['fechaVista'] }}
                                        @if ($fila['tipo'] === 'vendido')
                                            · <span class="mv-pendiente">pendiente de entrega</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="mv-product-cell">
                                @if ($fila['imagen'])
                                    <img class="mv-product-image" src="{{ $fila['imagen'] }}" alt="Imagen de {{ $fila['nombre'] }}" loading="lazy">
                                @else
                                    <span class="mv-product-image mv-product-image--empty" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg></span>
                                @endif
                                <div style="min-width:0;">
                            <div class="t">{{ $fila['nombre'] }}</div>
                            <div class="s">{{ ucfirst($m->item_type) }} · {{ ucfirst($fila['condicion']) }}</div>
                                
                                @if ($fila['piezas']->isNotEmpty())
                                    <div class="mv-piezas">
                                        @foreach ($fila['piezas']->sortByDesc(fn ($p) => $buscado !== '' && str_contains(mb_strtolower($p['etiqueta'].' '.$p['serie']), $buscado))->take(2) as $p)
                                            <span class="mv-pieza {{ $buscado !== '' && str_contains(mb_strtolower($p['etiqueta'].' '.$p['serie']), $buscado) ? 'es-buscada' : '' }}">
                                                <span class="mv-pieza-punto {{ $p['estado'] }}" title="{{ $p['estadoLabel'] }}"></span><b>{{ $p['etiqueta'] }}</b>@if ($p['serie'])<i>{{ $p['serie'] }}</i>@endif
                                            </span>
                                        @endforeach
                                        @if ($fila['piezas']->count() > 2)<span class="mv-pieza mv-pieza--mas" title="{{ $fila['piezas']->map(fn ($p) => $p['etiqueta'].' · '.$p['serie'])->implode(', ') }}">+{{ $fila['piezas']->count() - 2 }}</span>@endif
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td style="white-space:nowrap;"><span class="mv-qty">{{ $m->quantity }} {{ $m->unit }}</span></td>
                        <td>
                            @if ($fila['estados']->isNotEmpty())
                                <div class="mv-estados">
                                    @foreach ($fila['estados'] as $e)
                                        <span class="mv-est {{ $e['estado'] }}">{{ $e['n'] }} {{ $e['texto'] }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="mv-est-nada">—</span>
                            @endif
                        </td>
                        <td><span class="mv-cell-with-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 10 12 4l9 6v9H3v-9Z"/><path d="M8 19v-5h8v5"/></svg><span>{{ $fila['almacen'] }}</span></span></td>
                        <td><span class="mv-cell-with-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="7" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg><span>{{ $fila['quien'] }}</span></span></td>
                        <td style="text-align:right; white-space:nowrap;">
                            @include('structure.gestion_Inventario.entrada_salida._acciones', ['movimiento' => $m])
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <span class="ico">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                                </span>
                                <h3>Todavía no hay movimientos</h3>
                                <p>Registra la primera entrada y aparecerá aquí con su evidencia.</p>
                                <a href="{{ route('inventory.movimientos.create') }}" class="btn">Nueva entrada</a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
        <x-ui.view-switch key="movimientos" />
    </div>

    {{-- ===================== Vista tarjetas ===================== --}}
    <div class="data-cards" data-view-cards style="display:none;">
        <?php if ($filas->isNotEmpty()): ?>
            <?php foreach ($filas as $fila): ?>
            <?php $m = $fila['modelo']; ?>

            <article class="data-card f-row mv-clic" tabindex="0" role="link"
                     aria-label="Ver detalle de {{ $m->folio }}"
                     data-ver="{{ route('inventory.movimientos.show', $m) }}"
                     @foreach ($datos($fila) as $attr => $valor) {{ $attr }}="{{ $valor }}" @endforeach>
                <div class="data-card-top">
                    <span class="mv-ico {{ $fila['tipo'] }}">
                        @if ($fila['tipo'] === 'entrada')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                        @elseif ($fila['tipo'] === 'salida')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
                        @elseif ($fila['tipo'] === 'vendido')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M8 21H3v-5"/><path d="M21 3 3 21"/></svg>
                        @endif
                    </span>
                    <div style="min-width:0; flex:1;">
                        <div class="t">{{ $m->folio }}</div>
                        <div class="s">
                            {{ $fila['fechaVista'] }}
                            @if ($fila['tipo'] === 'vendido')
                                · <span class="mv-pendiente">pendiente de entrega</span>
                            @endif
                        </div>
                    </div>
                    <span class="badge {{ $tono[$fila['tipo']] ?? '' }}">{{ $fila['tipoLabel'] }}</span>
                </div>

                <dl>
                    <div><dt>Equipo</dt><dd>{{ $fila['nombre'] }}
                        
                                @if ($fila['piezas']->isNotEmpty())
                                    <div class="mv-piezas">
                                        @foreach ($fila['piezas']->sortByDesc(fn ($p) => $buscado !== '' && str_contains(mb_strtolower($p['etiqueta'].' '.$p['serie']), $buscado))->take(2) as $p)
                                            <span class="mv-pieza {{ $buscado !== '' && str_contains(mb_strtolower($p['etiqueta'].' '.$p['serie']), $buscado) ? 'es-buscada' : '' }}">
                                                <span class="mv-pieza-punto {{ $p['estado'] }}" title="{{ $p['estadoLabel'] }}"></span><b>{{ $p['etiqueta'] }}</b>@if ($p['serie'])<i>{{ $p['serie'] }}</i>@endif
                                            </span>
                                        @endforeach
                                        @if ($fila['piezas']->count() > 2)<span class="mv-pieza mv-pieza--mas" title="{{ $fila['piezas']->map(fn ($p) => $p['etiqueta'].' · '.$p['serie'])->implode(', ') }}">+{{ $fila['piezas']->count() - 2 }}</span>@endif
                                    </div>
                                @endif
                    </dd></div>
                    <div><dt>Cantidad</dt><dd>{{ $m->quantity }} {{ $m->unit }}</dd></div>
                    <div><dt>Estado</dt><dd>
                            @if ($fila['estados']->isNotEmpty())
                                <div class="mv-estados">
                                    @foreach ($fila['estados'] as $e)
                                        <span class="mv-est {{ $e['estado'] }}">{{ $e['n'] }} {{ $e['texto'] }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="mv-est-nada">—</span>
                            @endif
                    </dd></div>
                    <div><dt>Condición</dt><dd>{{ ucfirst($fila['condicion']) }}</dd></div>
                    <div><dt>Almacén</dt><dd>{{ $fila['almacen'] }}</dd></div>
                    <div><dt>Registró</dt><dd>{{ $fila['quien'] }}</dd></div>
                </dl>

                <div class="data-card-foot">
                    @include('structure.gestion_Inventario.entrada_salida._acciones', ['movimiento' => $m])
                </div>
            </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <span class="ico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                    </span>
                    <h3>Todavía no hay movimientos</h3>
                    <p>Registra la primera entrada y aparecerá aquí con su evidencia.</p>
                    <a href="{{ route('inventory.movimientos.create') }}" class="btn">Nueva entrada</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    {{-- Aviso cuando los filtros no dejan nada visible --}}
    <div class="card" id="fVacio" hidden>
        <div class="empty-state">
            <span class="ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </span>
            <h3>Ningún movimiento coincide</h3>
            <p>Prueba a quitar algún filtro o a cambiar la búsqueda.</p>
            <button type="button" class="btn" data-limpiar-filtros>Limpiar filtros</button>
        </div>
    </div>

    <p class="f-conteo" id="fConteo">Mostrando {{ $movements->count() }} de {{ $movements->total() }} movimientos</p>

    @if ($errors->has('cancelar_salida'))
        <div class="mv-inline-error">{{ $errors->first('cancelar_salida') }}</div>
    @endif

    @include('partials._paginacion', ['paginator' => $movements, 'mostrarSelectorPagina' => true])

    {{-- ===================== Eliminar ===================== --}}
    <dialog id="modalEliminar" class="mv-modal">
        <form method="POST" action="" id="formEliminar">
            @csrf
            @method('DELETE')

            <div class="mv-modal-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>

            <h3>Eliminar movimiento</h3>
            <p class="campo-nota">
                Se va a eliminar <b data-folio-eliminar></b> y las piezas que dio de alta,
                con sus fotos y su video. No se puede deshacer.
            </p>

            @error('movimiento')<p class="err">{{ $message }}</p>@enderror

            <div class="mv-modal-pie">
                <button type="button" class="btn btn--ghost" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="btn btn--danger">Eliminar</button>
            </div>
        </form>
    </dialog>

    <style>
        /* Solo lo propio de esta pantalla: lo demás vive en los partials. */
        .mv-table { width:100%; border-collapse:collapse; }
        .mv-product-cell { display:flex; align-items:center; gap:10px; min-width:220px; }
        .mv-product-image { display:block; flex:0 0 44px; width:44px; height:44px; object-fit:cover; border:1px solid var(--border); border-radius:10px; background:var(--surface-2); }
        .mv-product-image--empty { display:flex; align-items:center; justify-content:center; color:var(--muted); }
        .mv-product-image--empty svg { width:22px; height:22px; }
        .mv-table .mv-select-col { width:36px; padding-left:8px; padding-right:3px; text-align:center; }
        .mv-table .mv-select-col input,
        .mv-table input.mv-etq { appearance:none; -webkit-appearance:none; display:inline-grid; place-items:center; width:14px; height:14px; margin:0; border:1.5px solid #8eadd0; border-radius:4px; background:linear-gradient(145deg,rgba(15,40,70,.9),rgba(7,22,42,.85)); color:#fff; cursor:pointer; vertical-align:middle; box-shadow:inset 0 0 0 1px rgba(255,255,255,.04),0 1px 2px rgba(0,0,0,.22); transition:background .15s,border-color .15s,box-shadow .15s,transform .15s; }
        .mv-table .mv-select-col input:hover,
        .mv-table input.mv-etq:hover { border-color:#4ba8ff; background:#163860; box-shadow:0 0 0 3px rgba(22,131,247,.12); }
        .mv-table .mv-select-col input:focus-visible,
        .mv-table input.mv-etq:focus-visible { outline:none; border-color:#1683f7; box-shadow:0 0 0 3px rgba(22,131,247,.22); }
        .mv-table .mv-select-col input:checked,
        .mv-table input.mv-etq:checked { border-color:#62b8ff; background:linear-gradient(145deg,#1683f7,#0d5fbe); box-shadow:0 0 0 3px rgba(22,131,247,.14),0 2px 5px rgba(22,131,247,.24); }
        .mv-table .mv-select-col input:checked::after,
        .mv-table input.mv-etq:checked::after { content:''; width:6px; height:3px; border-left:1.5px solid #fff; border-bottom:1.5px solid #fff; transform:rotate(-45deg) translateY(-1px); }
        .mv-table .mv-select-col input:indeterminate { border-color:#39a0ff; background:#123d70; }
        .mv-table .mv-select-col input:indeterminate::after { content:''; width:7px; height:1.5px; border-radius:2px; background:#fff; }
        .mv-list-shell > .view-switch { border-radius:8px; box-shadow:0 5px 14px rgba(0,0,0,.2); }
        .mv-list-shell > .view-switch button { width:30px; height:30px; }
        .mv-list-shell > .view-switch svg { width:14px; height:14px; }
        .mv-table { border:1px solid #203652; border-radius:12px; border-spacing:0; overflow:hidden; background:#0f1b30; }
        .mv-table thead th { padding:10px 12px; border-bottom:1px solid #294668; background:#102442; color:#a7bddb; font-size:11px; font-weight:700; white-space:nowrap; }
        .mv-table tbody td { padding:9px 12px; border-bottom:1px solid rgba(41,70,104,.58); color:#dce8f8; font-size:12px; vertical-align:middle; }
        .mv-table tbody tr:last-child td { border-bottom:0; }
        .mv-table tbody tr.mv-clic:hover { background:linear-gradient(90deg,rgba(22,131,247,.11),rgba(22,131,247,.03)); }
        .mv-table .cell-id { gap:8px; }
        .mv-table .mv-ico { width:28px; height:28px; flex-basis:28px; border-radius:8px; }
        .mv-table .mv-ico svg { width:15px; height:15px; }
        .mv-table .mv-product-cell { min-width:250px; gap:10px; }
        .mv-table .mv-product-image { flex-basis:56px; width:56px; height:42px; border-color:#2b527c; border-radius:8px; }
        .mv-table .mv-product-image--empty svg { width:20px; height:20px; }
        .mv-table .t { color:#f1f5f9; font-size:12px; font-weight:750; line-height:1.25; }
        .mv-table .s { margin-top:2px; color:#91a9c7; font-size:10px; line-height:1.25; }
        .mv-qty { display:inline-flex; min-width:48px; justify-content:center; padding:6px 9px; border-radius:7px; background:#17365f; color:#e9f2ff; font-size:11px; font-weight:750; }
        .mv-cell-with-icon { display:flex; align-items:center; gap:7px; color:#cbd9eb; }
        .mv-cell-with-icon svg { flex:0 0 17px; width:17px; height:17px; color:#91afd2; }
        .mv-table .mv-actions, .mv-table td:last-child { color:#91afd2; }

        /* La fila entera abre el detalle, así que se ve y se enfoca como algo
           en lo que se puede hacer clic. */
        .mv-clic { cursor:pointer; }
        .mv-table tbody tr.mv-clic:hover { background:var(--surface-2); }
        .mv-clic:focus-visible { outline:2px solid var(--primary); outline-offset:-2px; }

        .mv-ico { display:flex; align-items:center; justify-content:center; width:36px; height:36px;
                  border-radius:10px; flex:0 0 36px; background:var(--surface-2); color:var(--muted); }
        .mv-ico svg { width:17px; height:17px; }
        .mv-ico.entrada { background:var(--green-soft); color:var(--green); }
        .mv-ico.salida { background:var(--danger-soft); color:var(--danger); }
        .mv-ico.vendido { background:var(--accent-soft); color:var(--accent); }
        .mv-ico.transferencia { background:var(--primary-soft); color:var(--primary); }
        /* Ya se vendió y se descontó del stock, pero el equipo sigue aquí. */
        .mv-pendiente { color:var(--accent); font-weight:600; }

        .mv-modal { width:min(420px, calc(100vw - 32px)); padding:24px; border:1px solid var(--border);
                    border-radius:16px; background:var(--surface); color:var(--text); }
        .mv-modal::backdrop { background:rgba(15,23,42,.45); }
        .mv-modal h3 { margin:0 0 6px; font-size:17px; text-align:center; }
        .mv-modal .campo-nota { margin:0 0 4px; text-align:center; }
        .mv-modal-ico { width:52px; height:52px; margin:0 auto 12px; border-radius:50%;
                        display:flex; align-items:center; justify-content:center;
                        background:var(--danger-soft); color:var(--danger); }
        .mv-modal-ico svg { width:24px; height:24px; }
        .mv-modal-pie { display:flex; justify-content:flex-end; gap:10px; margin-top:18px; }
        /* Búsqueda arriba a lo ancho; debajo, una sola fila con el catálogo
           y los demás controles. */
        .f-toolbar > .flt { flex:1 0 100%; min-width:0; }
        .mv-filter-row { flex:1 0 100%; min-width:0; display:grid; grid-template-columns:minmax(0,1fr) auto auto; align-items:center; gap:8px; }
        .mv-filter-row > .flt { display:contents; }
        .mv-filter-row > .flt > .flt-btn { grid-column:1; min-width:0; }
        .mv-filter-row > .flt > .flt-panel { grid-column:1 / -1; position:static !important; display:grid !important; width:100% !important; max-width:none !important; max-height:none !important; overflow:visible !important; }
        .mv-filter-row > .flt > .flt-panel[hidden] { display:none !important; }
        .mv-filter-row > .flt > .flt-btn[aria-expanded="false"] + .flt-panel { display:none !important; visibility:hidden !important; }
        .mv-filter-row > .flt-toggles { grid-column:2; }
        .mv-filter-row > #fLimpiar { grid-column:3; }

        /* Los controles secundarios comparten una sola fila debajo del panel. */
        .f-toolbar > .flt-toggles,
        .f-toolbar > #fLimpiar { flex:0 0 auto !important; width:auto !important; }
        .f-toolbar > #fLimpiar { display:inline-flex; align-items:center; justify-content:center; padding:9px 11px; }
        .mv-list-shell { position:relative; }
        .mv-list-shell > .view-switch { position:absolute; top:4px; right:8px; z-index:3; }
        .mv-table thead th:last-child { padding-right:86px; }
        .flt-btn { width:100%; justify-content:flex-start; padding:14px 18px; border-radius:16px 16px 0 0; background:linear-gradient(135deg, color-mix(in srgb, var(--surface) 92%, var(--primary)), var(--surface)); }
        .flt-btn[aria-expanded="false"] { border-radius:16px; }
        .flt-heading { display:flex; flex-direction:column; align-items:flex-start; gap:2px; flex:1; text-align:left; }
        .flt-heading strong { font-size:16px; color:var(--text); }
        .flt-heading small { color:var(--muted); font-size:12px; font-weight:500; }
        .flt-chevron { margin-left:auto; font-size:22px; line-height:1; color:var(--muted); transition:transform .18s; }
        .flt-btn[aria-expanded="true"] .flt-chevron { transform:rotate(180deg); }
        .flt-panel { position:static; align-self:stretch; width:100%; max-height:none; overflow:visible; columns:1; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px 24px; padding:18px; border-radius:0 0 16px 16px; border-top:0; box-shadow:0 12px 28px rgba(0,0,0,.12); }
        .flt-panel[hidden] { display:none; }
        .flt-panel .mov-cat { grid-column:1 / -1; }
        .flt-panel .flt-group { margin:0; }
        .flt-panel > .btn { justify-self:start; }
        .mov-cat { min-width:0; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 24px; }
        .mov-cat [data-catalogo-filtros] { grid-column:1 / -1; }
        .flt-state-field { position:relative; padding-top:18px; }
        .flt-condition-field { position:relative; padding-top:18px; }
        .flt-panel .mov-cat [data-catalogo-filtros] { display:grid !important; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 24px !important; }
        .flt-panel .mov-cat [data-catalogo-filtros] label { flex:none !important; }
        .flt-panel .mov-cat .inv-filter-label { display:flex !important; }
        /* Este panel debe crecer dentro del flujo; sobrescribe el panel
           flotante general de tablas filtrables, que es angosto y desplazable. */
        .f-toolbar > .flt > .flt-panel { position:static !important; display:grid !important; width:100% !important; max-width:none !important; max-height:none !important; overflow:visible !important; }
        .f-toolbar > .flt > .flt-panel[hidden] { display:none !important; }
        .f-toolbar > .flt > .flt-btn[aria-expanded="false"] + .flt-panel { display:none !important; visibility:hidden !important; }
        .f-toolbar > .flt > .flt-panel .mov-cat [data-catalogo-filtros] { display:grid !important; grid-template-columns:repeat(2,minmax(0,1fr)) !important; }
        .mov-cat [data-catalogo-filtros] { display:flex !important; gap:8px !important; flex-wrap:nowrap !important; width:100%; }
        .mov-cat [data-catalogo-filtros] label { position:relative; flex:1 1 0 !important; min-width:0 !important;
            padding-top:18px; font-size:0; line-height:0; }
        .flt-panel .mov-cat .inv-filter-label { position:absolute; top:0; left:0; height:17px; display:flex !important; align-items:center; pointer-events:none; }
        .flt-panel .mov-cat [data-catalogo-filtros] .inv-filter-label {
            font-size:12px !important;
            line-height:16px !important;
            font-weight:600;
            color:var(--text);
            z-index:3;
        }
        .flt-panel .mov-cat .inv-filter-label svg { position:absolute; left:12px; top:30px; width:16px !important; height:16px !important; color:#a7bddb; z-index:2; }
        .flt-panel .mov-cat select { padding-left:42px !important; }
        .flt-state-box { min-width:0; border:1px solid var(--border); border-radius:12px; background:var(--surface); overflow:hidden; }
        .flt-state-box summary { display:flex; align-items:center; justify-content:space-between; min-height:42px; padding:0 13px; color:var(--text); font-size:13px; font-weight:600; cursor:pointer; list-style:none; }
        .flt-state-box summary::-webkit-details-marker { display:none; }
        .flt-state-title { display:flex; align-items:center; gap:8px; }
        .flt-state-title svg { width:17px; height:17px; color:#a7bddb; }
        .flt-state-chevron { color:var(--muted); font-size:20px; line-height:1; transition:transform .18s; }
        .flt-state-box[open] .flt-state-chevron { transform:rotate(180deg); }
        .flt-state-options { padding:4px 8px 8px; border-top:1px solid var(--border); }
        .flt-state-options .flt-opt { margin:2px 0; }
        .flt-panel > .flt-group:has(.legacy-movement-types) { display:none; }
        .flt-panel .flt-group:has(> h4:only-child) { display:none !important; }
        .flt-date-group h4 { display:flex; align-items:center; gap:7px; }
        .flt-date-group h4 svg { width:16px; height:16px; color:#a7bddb; }
        .flt-panel .flt-date-group .flt-fechas { margin-top:8px; }
        .flt-date-input { position:relative; display:block; }
        .flt-date-input svg { position:absolute; left:13px; top:50%; width:17px; height:17px; color:#a7bddb; transform:translateY(-50%); pointer-events:none; }
        .flt-panel .flt-date-group .flt-fechas input { height:42px; padding:0 13px 0 42px; border-radius:12px; font-size:13px; }
        .flt-actions { display:flex; align-items:flex-end; gap:10px; align-self:end; }
        .flt-actions .btn { min-height:42px; padding:10px 16px; border-radius:11px; font-size:13px; }
        .flt-actions .flt-apply { background:var(--primary); color:#fff; }
        .flt-actions .flt-clear { background:transparent; border:1px solid var(--border); color:var(--text); }
        .flt-actions .flt-clear:hover { border-color:var(--primary); color:var(--primary); background:var(--primary-soft); }
        .mov-cat [data-catalogo-filtros] label::after { content:''; position:absolute; right:13px; top:50%;
            width:6px; height:6px; border-right:1.6px solid var(--muted); border-bottom:1.6px solid var(--muted);
            transform:translateY(-70%) rotate(45deg); pointer-events:none; }
        .mov-cat .inv-filter-label { display:none !important; }
        .mov-cat .inv-filter-label svg { width:15px !important; height:15px !important; }
        .mov-cat select { -webkit-appearance:none; appearance:none; width:100%; height:38px; padding:0 32px 0 14px;
            border:1px solid var(--border); border-radius:999px; background:var(--surface); color:var(--muted);
            font:inherit; font-size:13px; line-height:38px; cursor:pointer; text-overflow:ellipsis;
            transition:border-color .15s, background-color .15s, color .15s; }
        .mov-cat select:hover { border-color:var(--muted); color:var(--text); }
        .mov-cat select:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }
        /* Con algo elegido se nota de un vistazo qué está filtrando. */
        .mov-cat select:not(:has(option[value=""]:checked)) { border-color:var(--primary); background:var(--primary-soft);
            color:var(--primary); font-weight:600; }
        .mov-cat label:has(select:not(:has(option[value=""]:checked)))::after { border-color:var(--primary); }
        .mov-cat select option { color:var(--text); background:var(--surface); font-weight:400; }
        @media (max-width:760px) {
            .flt-panel { width:100%; }
            .flt-panel { grid-template-columns:1fr; }
            .flt-panel .mov-cat { grid-column:auto; }
            .f-toolbar > .flt > .flt-panel .mov-cat [data-catalogo-filtros] { grid-template-columns:1fr !important; }
            .mov-cat { grid-template-columns:1fr; }
            .mov-cat [data-catalogo-filtros] { grid-column:auto; }
        }
        .f-toolbar > .flt .flt-panel { left:0; right:auto; }
        .f-toolbar > .flt > .flt-panel[hidden] { display:none !important; visibility:hidden !important; }
        .flt-condition-field .inv-filter-label { position:absolute; top:0; left:0; display:flex !important; align-items:center; }
        :root[data-theme="light"] .f-toolbar > .flt > .flt-panel {
            border:1px solid #d7dee8 !important;
            background:#ffffff !important;
            box-shadow:0 8px 22px rgba(15,23,42,.08);
        }
        :root[data-theme="light"] .flt-panel .mov-cat select,
        :root[data-theme="light"] .flt-panel .flt-date-input input {
            border:1px solid #cbd5e1 !important;
            background:#ffffff !important;
            color:#334155 !important;
        }
        :root[data-theme="light"] .flt-panel .mov-cat select:hover,
        :root[data-theme="light"] .flt-panel .flt-date-input input:hover,
        :root[data-theme="light"] .flt-panel .mov-cat select:focus,
        :root[data-theme="light"] .flt-panel .flt-date-input input:focus {
            border-color:#64748b !important;
        }
        :root[data-theme="light"] .flt-panel .mov-cat .inv-filter-label,
        :root[data-theme="light"] .flt-panel .flt-date-group h4,
        :root[data-theme="light"] .flt-panel .flt-state-title,
        :root[data-theme="light"] .flt-panel .flt-condition-field .inv-filter-label {
            color:#334155 !important;
        }
        :root[data-theme="light"] .flt-panel .mov-cat .inv-filter-label svg,
        :root[data-theme="light"] .flt-panel .flt-date-group h4 svg,
        :root[data-theme="light"] .flt-panel .flt-date-input svg,
        :root[data-theme="light"] .flt-panel .flt-state-title svg,
        :root[data-theme="light"] .flt-panel .flt-condition-field .inv-filter-label svg {
            color:#475569 !important;
            stroke:#475569 !important;
        }
        :root[data-theme="light"] .flt-panel .flt-state-box {
            border:1px solid #cbd5e1 !important;
            background:#ffffff !important;
        }
        :root[data-theme="light"] .flt-panel .flt-state-options { border-top-color:#e2e8f0 !important; }
        :root[data-theme="light"] .flt-panel .flt-state-chevron,
        :root[data-theme="light"] .flt-panel .mov-cat label::after { color:#475569 !important; border-color:#475569 !important; }
        /* En modo claro la tabla usa superficies claras; las tarjetas de
           métricas conservan deliberadamente su tratamiento oscuro. */
        :root[data-theme="light"] .mv-table {
            border-color:#cbd8e8;
            background:#ffffff;
            box-shadow:0 8px 20px rgba(15,23,42,.06);
        }
        :root[data-theme="light"] .mv-table thead th {
            border-bottom-color:#cbd8e8;
            background:#edf4fc;
            color:#334155;
        }
        :root[data-theme="light"] .mv-table tbody td {
            border-bottom-color:#e2e8f0;
            color:#334155;
        }
        :root[data-theme="light"] .mv-table tbody tr.mv-clic:hover {
            background:#f3f8fe;
        }
        :root[data-theme="light"] .mv-table .t { color:#1e293b; }
        :root[data-theme="light"] .mv-table .s { color:#64748b; }
        :root[data-theme="light"] .mv-table .mv-product-image {
            border-color:#bfd0e4;
            background:#f8fafc;
        }
        :root[data-theme="light"] .mv-table .mv-product-image--empty { color:#64748b; }
        :root[data-theme="light"] .mv-qty {
            background:#dbeafe;
            color:#1d4ed8;
        }
        :root[data-theme="light"] .mv-cell-with-icon { color:#475569; }
        :root[data-theme="light"] .mv-cell-with-icon svg { color:#64748b; }
        :root[data-theme="light"] .mv-table .mv-actions,
        :root[data-theme="light"] .mv-table td:last-child { color:#64748b; }
        :root[data-theme="light"] .mv-table .mv-select-col input,
        :root[data-theme="light"] .mv-table input.mv-etq {
            border-color:#94a9c2;
            background:#ffffff;
            box-shadow:inset 0 0 0 1px rgba(15,23,42,.04);
        }
        :root[data-theme="light"] .mv-table .mv-select-col input:hover,
        :root[data-theme="light"] .mv-table input.mv-etq:hover { background:#eff6ff; border-color:#3b82f6; }
        :root[data-theme="light"] .mv-table .mv-select-col input:checked,
        :root[data-theme="light"] .mv-table input.mv-etq:checked { background:#1683f7; border-color:#1683f7; }
        :root[data-theme="light"] .mv-table .mv-select-col input:indeterminate { background:#dbeafe; border-color:#3b82f6; }
        @media (max-width:520px) { .mv-modal-pie .btn { flex:1; justify-content:center; } }
    </style>

    @include('partials.tabla-filtrable.estilos')

    @include('partials.tabla-filtrable.script', [
        'formServidor' => 'filtrosMovimientos',
        'singular' => 'movimiento',
        'plural' => 'movimientos',
        'estadoCampo' => 'tipo',
        // Entradas y salidas son alternativas: limpiar debe mostrar las dos.
        'toggleInicial' => null,
        'etiquetas' => [
            'tipo' => 'Tipo',
            'condicion' => 'Condición',
            'almacen' => 'Almacén',
            'quien' => 'Registró',
            'estado:entrada' => 'Solo entradas',
            'estado:salida' => 'Solo salidas',
        ],
    ])

    @push('scripts')
        <script>
        (function () {
            /*
            | Se escucha en document y en fase de CAPTURA, por dos razones:
            |
            |  - Engancharse de inmediato, sin esperar DOMContentLoaded: para
            |    cuando este script corre, ese evento puede haber pasado ya.
            |  - El menú de tres puntos corta la propagación de los clics que
            |    ocurren dentro de él (para no cerrarse solo), así que en
            |    fase de burbuja el clic en "Eliminar" nunca llegaba aquí.
            */
            document.addEventListener('click', function (e) {
                const modal = document.getElementById('modalEliminar');
                if (!modal) return;

                const boton = e.target.closest('[data-eliminar-movimiento]');

                if (boton) {
                    const form = document.getElementById('formEliminar');
                    form.action = boton.dataset.url;
                    modal.querySelector('[data-folio-eliminar]').textContent = boton.dataset.folio;
                    modal.showModal();

                    return;
                }

                // Clic en el fondo: el objetivo es el propio <dialog>.
                if (e.target === modal || e.target.closest('[data-cerrar-modal]')) {
                    modal.close();
                }
            }, true);

            document.addEventListener('submit', function (e) {
                const form = e.target.closest('[data-cancelar-salida-form]');
                if (!form) return;
                if (form.dataset.confirmado) return;
                e.preventDefault();
                window.confirmModal({
                    title: 'Cancelar salida ' + form.dataset.folio,
                    message: 'Si está asociada a una venta, el sistema te indicará dónde debes cancelarla.',
                    confirmText: 'Cancelar salida',
                    danger: true,
                }).then(function (ok) {
                    if (!ok) return;
                    form.dataset.confirmado = '1';
                    form.submit();
                });
            }, true);

            /*
            | Abrir el detalle al hacer clic en la fila (o en la tarjeta).
            |
            | Se ignora lo que ya tiene su propia acción: el menú de tres
            | puntos, enlaces y botones. También se ignora si el usuario
            | estaba seleccionando texto, porque copiar un folio no debe
            | sacarte de la pantalla.
            */
            document.addEventListener('click', function (e) {
                const fila = e.target.closest('[data-ver]');
                if (! fila) return;

                if (e.target.closest('a, button, input, select, textarea, label, [data-row-menu]')) return;
                if ((window.getSelection()?.toString() || '').trim() !== '') return;

                // Clic con la rueda o con Ctrl/Cmd: en pestaña nueva.
                if (e.metaKey || e.ctrlKey) {
                    window.open(fila.dataset.ver, '_blank');

                    return;
                }

                window.location = fila.dataset.ver;
            });

            // El catálogo se aplica en cuanto se elige (ya no hay botón
            // "Aplicar"); se espera un turno para que el tipo termine de
            // rellenar subtipo, marca y modelo.
            document.querySelectorAll('#filtrosMovimientos [data-catalogo]').forEach(function (select) {
                select.addEventListener('change', function () {
                    const bloque = document.querySelector('#filtrosMovimientos [data-flt]');
                    const panel = bloque && bloque.querySelector('[data-flt-panel]');
                    if (panel && !panel.hidden) {
                        try { sessionStorage.setItem('filtros-abiertos:filtrosMovimientos', '1'); } catch (e) {}
                    }
                    setTimeout(function () { document.getElementById('filtrosMovimientos').requestSubmit(); }, 0);
                });
            });

            // El selector de Estado representa el mismo filtro que el grupo
            // de movimientos, pero conserva una sola selección visible.
            const filtrosForm = document.getElementById('filtrosMovimientos');
            const condicionFiltro = document.getElementById('mov-condicion-filtro');
            if (filtrosForm) {
                filtrosForm.addEventListener('submit', function () {
                    filtrosForm.querySelectorAll('[data-condicion-filtro-hidden]').forEach(function (input) {
                        input.remove();
                    });

                    if (condicionFiltro && condicionFiltro.value) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'condiciones[]';
                        input.value = condicionFiltro.value;
                        input.dataset.condicionFiltroHidden = 'true';
                        filtrosForm.appendChild(input);
                    }
                });
            }

            // Con el teclado: Enter sobre la fila enfocada hace lo mismo.
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return;

                const fila = e.target.closest?.('[data-ver]');
                if (! fila || e.target !== fila) return;

                window.location = fila.dataset.ver;
            });

        })();
        </script>
    @endpush
    <script>
        (function () {
            const boton = document.getElementById('mvEtiquetas');
            const contador = document.getElementById('mvEtqN');
            const todas = document.getElementById('mvEtqTodas');
            const marcadas = () => [...document.querySelectorAll('.mv-etq:checked')].map(c => c.value);
            function pintar() {
                const cantidad = marcadas().length;
                contador.textContent = cantidad;
                boton.disabled = cantidad === 0;
                boton.classList.toggle('is-ready', cantidad > 0);
                const visibles = [...document.querySelectorAll('.mv-etq')];
                todas.checked = visibles.length > 0 && visibles.every(c => c.checked);
                todas.indeterminate = cantidad > 0 && !todas.checked;
            }
            document.addEventListener('change', function (event) {
                if (event.target === todas) {
                    document.querySelectorAll('.mv-etq').forEach(function (checkbox) {
                        if (!checkbox.closest('[hidden]') && checkbox.closest('tr')?.style.display !== 'none') checkbox.checked = todas.checked;
                    });
                }
                if (event.target === todas || event.target.matches('.mv-etq')) pintar();
            });
            boton.addEventListener('click', function () {
                const ids = marcadas();
                if (ids.length) window.open(@json(route('inventory.etiquetas.lote')) + '?' + ids.map(id => 'movimientos[]=' + id).join('&'), '_blank');
            });
            pintar();
        })();
    </script>
    <script>
        (function () {
            const caja = document.querySelector('[data-buscador]');
            if (!caja) return;
            const input = caja.querySelector('#fBuscar');
            const lista = caja.querySelector('[data-sugerencias]');
            const limpiar = caja.querySelector('[data-buscar-limpiar]');
            const form = document.getElementById('filtrosMovimientos');
            const URL_BUSCAR = @json(route('inventory.movimientos.buscar'));
            let turno = 0, temporizador = null, activo = -1;

            const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            function resaltar(texto, q) {
                let html = esc(texto);
                q.split(/\s+/).filter(p => p.length > 1).forEach(p => {
                    const re = new RegExp('(' + p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
                    html = html.replace(re, '<mark>$1</mark>');
                });
                return html;
            }
            function abrir(si) { lista.hidden = !si; input.setAttribute('aria-expanded', si ? 'true' : 'false'); if (!si) activo = -1; }
            function filtrarLista() { abrir(false); form.requestSubmit(); }

            function pintar(piezas, q) {
                const ico = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>';
                let html = piezas.length ? '<p class="mv-sug-t">Piezas</p>' : '<p class="mv-sug-nada">Ninguna pieza con «' + esc(q) + '». Enter busca también en los movimientos.</p>';
                piezas.forEach(p => {
                    html += '<a href="' + esc(p.url || '#') + '" role="option" aria-selected="false">'
                        + '<span class="mv-sug-ico">' + ico + '</span>'
                        + '<span class="mv-sug-txt"><b>' + resaltar(p.etiqueta, q) + (p.serie ? '<i>' + resaltar(p.serie, q) + '</i>' : '') + '</b>'
                        + '<small>' + resaltar(p.equipo, q) + (p.detalle ? ' · ' + esc(p.detalle) : '') + '</small></span>'
                        + '<span class="mv-sug-est ' + (p.vendida ? 'vendida' : '') + '">' + esc(p.estado) + '</span></a>';
                });
                html += '<button type="button" class="mv-sug-pie" data-sug-todo>Ver todos los movimientos con «' + esc(q) + '» <span aria-hidden="true">↵</span></button>';
                lista.innerHTML = html;
                abrir(true);
            }

            async function consultar() {
                const q = input.value.trim();
                limpiar.hidden = !input.value;
                if (q.length < 2) { abrir(false); return; }
                const mio = ++turno;
                try {
                    const r = await fetch(URL_BUSCAR + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!r.ok || mio !== turno) return;
                    pintar((await r.json()).piezas || [], q);
                } catch (e) { /* sin red: Enter sigue filtrando la lista */ }
            }

            input.addEventListener('input', function () { clearTimeout(temporizador); temporizador = setTimeout(consultar, 220); });
            input.addEventListener('focus', function () { if (input.value.trim().length >= 2 && lista.innerHTML) abrir(true); });
            input.addEventListener('keydown', function (e) {
                const opciones = [...lista.querySelectorAll('a')];
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    if (lista.hidden || !opciones.length) return;
                    e.preventDefault();
                    activo = (activo + (e.key === 'ArrowDown' ? 1 : -1) + opciones.length) % opciones.length;
                    opciones.forEach((o, i) => o.setAttribute('aria-selected', i === activo ? 'true' : 'false'));
                    opciones[activo].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (!lista.hidden && activo >= 0 && opciones[activo]) window.location = opciones[activo].href;
                    else filtrarLista();
                } else if (e.key === 'Escape') {
                    abrir(false);
                }
            });
            lista.addEventListener('click', function (e) { if (e.target.closest('[data-sug-todo]')) filtrarLista(); });
            limpiar.addEventListener('click', function () {
                const habia = @json(filled($filters['search'] ?? null));
                input.value = ''; limpiar.hidden = true; abrir(false); input.focus();
                if (habia) form.requestSubmit();
            });
            document.addEventListener('click', function (e) { if (!caja.contains(e.target)) abrir(false); });
            // "/" enfoca el buscador desde cualquier parte (menos al escribir en otro campo).
            document.addEventListener('keydown', function (e) {
                if (e.key !== '/' || e.ctrlKey || e.metaKey) return;
                if (e.target.closest('input, textarea, select, [contenteditable="true"]')) return;
                e.preventDefault(); input.focus(); input.select();
            });
        })();
    </script>
    @include('structure.gestion_Inventario.entrada_salida._escaner_estatus')
@endsection
