@extends('layouts.dashboard')

@section('title', 'Procesos')
@section('page-title', 'Procesos')
@section('page-sub', 'Lo que está en ingeniería, hojalatería y limpieza antes de poder venderse')

@section('content')
    @php
        $filas = $pasos->map(function ($paso) {
            $pieza = $paso->pieza;
            $prod = $pieza->producto;

            return [
                'paso' => $paso,
                'pieza' => $pieza,
                'equipo' => trim(collect([$prod?->tipo_equipo, $prod?->subtipo, $prod?->marca, $prod?->modelo])->filter()->implode(' ')) ?: 'Equipo',
                // Para la tarjeta: tipo-subtipo, marca y modelo por separado.
                'tipo' => collect([$prod?->tipo_equipo, $prod?->subtipo])->filter()->implode(' - ') ?: 'Sin tipo',
                'marca_modelo' => collect([$prod?->marca, $prod?->modelo])->filter()->implode(' · ') ?: 'Sin marca ni modelo',
                'responsable' => $paso->responsable?->name ?: 'Sin asignar',
                'dias' => $paso->diasDetenida(),
                'fecha' => ($paso->iniciado_en ?? $paso->created_at)?->format('Y-m-d') ?? '',
            ];
        });

        $responsables = $filas->pluck('responsable')->unique()->sort()->values();
        $esAdmin = (bool) auth()->user()?->isAdmin();

        $datos = fn (array $f) => [
            'data-buscar' => mb_strtolower($f['pieza']->codigo.' '.$f['equipo'].' '.$f['responsable'].' '.($f['pieza']->no_serie ?? '')),
            'data-proceso' => $f['paso']->proceso,
            'data-avance' => $f['paso']->estado,
            'data-responsable' => $f['responsable'],
            'data-condicion' => $f['pieza']->condicion,
            'data-atorada' => $f['dias'] >= 7 ? '1' : '0',
            'data-fecha' => $f['fecha'],
        ];
    @endphp

    @if (session('status'))
        <x-ui.alert type="ok">{{ session('status') }}</x-ui.alert>
    @endif

    {{-- ===================== Métricas ===================== --}}
    {{-- Cada tarjeta deja en las colas solo lo que dice; las gráficas salen de las piezas reales. --}}
    @php
        $totalPasos = $pasos->count();
        $serieEspera = \App\Support\KpiSerie::mensual($pasos->where('estado', 'pendiente'), 'created_at');
        $pctCurso = \App\Support\KpiSerie::pct($resumen['en_curso'], $totalPasos);
        $pctAtoradas = \App\Support\KpiSerie::pct($resumen['atoradas'], $totalPasos);
    @endphp
    <div class="kpi-row">
        <x-ui.kpi :value="$resumen['en_cola']" label="Esperando turno" color="blue" grafica="barras" :serie="$serieEspera"
                  :filtro="['checks' => ['avance' => ['pendiente']]]" titulo="Ver solo las piezas que esperan turno">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$resumen['en_curso']" :label="'En curso ahorita · '.$pctCurso.'% de la cola'" color="amber" grafica="dona"
                  :pct="$pctCurso" :leyenda-num="$totalPasos" leyenda="en procesos"
                  :filtro="['checks' => ['avance' => ['en_curso']]]" titulo="Ver solo las piezas que se están trabajando">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$resumen['atoradas']" :label="'Más de una semana detenidas · '.$pctAtoradas.'%'" color="danger" grafica="dona"
                  :pct="$pctAtoradas" :leyenda-num="$totalPasos - $resumen['atoradas']" leyenda="al día"
                  :filtro="['checks' => ['pref' => ['atorada']]]" titulo="Ver solo las piezas detenidas 7 días o más">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$totalSalieron" label="Salieron y ya son stock" color="green" grafica="barras" :serie="$serieSalieron"
                  :href="$listas->isNotEmpty() ? '#prSalieron' : null" titulo="Piezas que terminaron sus procesos, por mes">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6 9 17l-5-5"/></svg></x-slot:icon>
        </x-ui.kpi>
    </div>

    {{-- ===================== Búsqueda y filtros ===================== --}}
    <div class="f-toolbar">
        <div class="f-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="fBuscar" placeholder="Buscar por etiqueta, equipo, serie o responsable" autocomplete="off">
        </div>

        <div class="flt" data-flt>
            <button type="button" class="flt-btn" data-flt-toggle aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filtros
                <span class="flt-count" data-flt-count hidden>0</span>
            </button>

            <div class="flt-panel" data-flt-panel hidden>
                <div class="flt-group">
                    <h4>Proceso</h4>
                    @foreach (\App\Models\PiezaProceso::PROCESOS as $clave => $nombre)
                        <label class="flt-opt">
                            <span class="flt-opt-txt">{{ $nombre }}</span>
                            <input type="checkbox" data-f="proceso" value="{{ $clave }}">
                        </label>
                    @endforeach
                </div>

                <div class="flt-group">
                    <h4>Cómo va</h4>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Esperando turno</span>
                        <input type="checkbox" data-f="avance" value="pendiente">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">En curso</span>
                        <input type="checkbox" data-f="avance" value="en_curso">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Detenidas más de una semana</span>
                        <input type="checkbox" data-f="pref" value="atorada">
                    </label>
                </div>

                <div class="flt-group">
                    <h4>Condición</h4>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Equipo nuevo</span>
                        <input type="checkbox" data-f="condicion" value="nuevo">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Equipo usado</span>
                        <input type="checkbox" data-f="condicion" value="usado">
                    </label>
                </div>

                @if ($responsables->count() > 1)
                    <div class="flt-group">
                        <h4>Responsable</h4>
                        @foreach ($responsables as $quien)
                            <label class="flt-opt">
                                <span class="flt-opt-txt">{{ $quien }}</span>
                                <input type="checkbox" data-f="responsable" value="{{ $quien }}">
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="flt-group">
                    <h4>Entró al proceso</h4>
                    <div class="flt-fechas">
                        <input type="date" data-f="desde" aria-label="Desde">
                        <input type="date" data-f="hasta" aria-label="Hasta">
                    </div>
                </div>
            </div>
        </div>

        {{-- Accesos rápidos por proceso --}}
        <div class="flt-toggles" role="group" aria-label="Proceso">
            <button type="button" class="flt-tgl" data-f="estado" data-valor="mantenimiento" title="Solo ingeniería" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </button>
            <button type="button" class="flt-tgl" data-f="estado" data-valor="hojalateria" title="Solo hojalatería" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </button>
        </div>

        <button type="button" class="flt-btn flt-btn--icon" id="fLimpiar" title="Limpiar todos los filtros" aria-label="Limpiar filtros">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 3H2l8 9.46V19l4 2v-8.54"/><line x1="16" y1="5" x2="22" y2="11"/><line x1="22" y1="5" x2="16" y2="11"/></svg>
        </button>
    </div>

    <div class="flt-chips" id="fChips" hidden></div>

    {{-- ===================== Las colas, una por proceso ===================== --}}
    <div class="pr-colas">
        @foreach (\App\Models\PiezaProceso::PROCESOS as $clave => $nombre)
            @php
                $delProceso = $filas->where('paso.proceso', $clave);
                $colorCola = \App\Models\PiezaProceso::COLORES[$clave] ?? 'azul';
            @endphp

            <section class="pr-cola" data-cola="{{ $clave }}" data-color="{{ $colorCola }}">
                @php
                    $nCola = $delProceso->where('paso.estado', 'pendiente')->count();
                    $nCurso = $delProceso->where('paso.estado', 'en_curso')->count();
                @endphp
                {{-- En el celular la cabecera abre y cierra la cola entera. --}}
                <header class="pr-cola-cab" data-cola-tgl>
                    <div class="pr-cola-tit">
                        <h3>{{ $nombre }}</h3>
                        <span class="pr-cola-sub">{{ $nCola }} por hacer · {{ $nCurso }} en curso</span>
                    </div>
                    {{-- El contador lo recalcula el filtro, para que diga lo
                         que de verdad se está viendo. --}}
                    <span class="pr-cola-n" data-cola-n>{{ $delProceso->count() }}</span>
                    <svg class="pr-cola-flecha" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </header>

                <div class="pr-cola-list">
                @forelse ($delProceso as $fila)
                    @php
                        $paso = $fila['paso'];
                        $pieza = $fila['pieza'];
                        $enCurso = $paso->estado === 'en_curso';
                        $sig = $pieza->procesos->where('estado', 'pendiente')->where('id', '!=', $paso->id);
                    @endphp

                    <article class="pr-card f-row {{ $fila['dias'] >= 7 ? 'is-atorada' : '' }}" @foreach ($datos($fila) as $attr => $valor) {{ $attr }}="{{ $valor }}" @endforeach>
                        {{-- Lo importante es la serie del fabricante; luego tipo-subtipo,
                             marca y modelo, y la etiqueta interna MB- en letra chica. --}}
                        <div class="pr-card-top">
                            <span class="pr-serie">{{ $pieza->no_serie ?: 'Sin serie' }}</span>
                            <span class="pr-estado {{ $enCurso ? 'en-curso' : '' }}">{{ $enCurso ? 'En curso' : 'En cola' }}</span>
                        </div>
                        <div class="pr-tipo">{{ $fila['tipo'] }}</div>
                        <div class="pr-marca">{{ $fila['marca_modelo'] }}</div>
                        <span class="pr-codigo">{{ $pieza->codigo }}</span>

                        @if ($paso->motivo)
                            <p class="pr-motivo">{{ $paso->motivo }}</p>
                        @endif

                        <dl class="pr-datos">
                            <div>
                                <dt>Detenida</dt>
                                <dd class="{{ $fila['dias'] >= 7 ? 'pr-alerta' : '' }}">{{ $fila['dias'] === 0 ? 'Hoy' : $fila['dias'].' '.($fila['dias'] === 1 ? 'día' : 'días') }}</dd>
                            </div>
                            <div>
                                <dt>Responsable</dt>
                                <dd class="{{ $paso->responsable ? '' : 'pr-tenue' }}"><x-ui.usuario :u="$paso->responsable" vacio="Sin asignar" /></dd>
                            </div>
                            <div>
                                <dt>Al terminar</dt>
                                <dd>{{ $sig->isNotEmpty() ? 'Sigue en '.$sig->map->nombre()->implode(', ') : 'Pasa a stock' }}</dd>
                            </div>
                        </dl>

                        <div class="pr-pie">
                            <a href="{{ route('inventory.procesos.show', $paso) }}" class="pr-accion {{ $enCurso ? 'en-curso' : '' }}">
                                {{ ! \App\Services\Almacen\ColasDeProcesos::leToca(auth()->user(), $paso) ? 'Ver proceso' : ($enCurso ? 'Continuar' : 'Trabajar esta pieza') }}
                            </a>
                            @if ($esAdmin)
                                <button type="button" class="pr-asignar" title="Asignar a alguien"
                                        data-asignar="{{ route('inventory.procesos.asignar', $paso) }}"
                                        data-pieza="{{ $pieza->no_serie ?: $pieza->codigo }}"
                                        data-detalle="{{ $paso->nombre() }} · {{ $fila['tipo'] }}"
                                        data-actual="{{ $paso->responsable_id }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                    <span>{{ $paso->responsable ? 'Reasignar' : 'Asignar' }}</span>
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="pr-cola-vacia">Nada esperando en {{ mb_strtolower($nombre) }}.</p>
                @endforelse

                {{-- Sale cuando los filtros dejan esta cola sin nada. --}}
                <p class="pr-cola-vacia" data-cola-filtrada hidden>Ninguna coincide con el filtro.</p>
                </div>
            </section>
        @endforeach
    </div>

    <div class="card" id="fVacio" hidden>
        <div class="empty-state">
            <span class="ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </span>
            <h3>Ninguna pieza coincide</h3>
            <p>Prueba a quitar algún filtro o a cambiar la búsqueda.</p>
            <button type="button" class="btn" data-limpiar-filtros>Limpiar filtros</button>
        </div>
    </div>

    <p class="f-conteo" id="fConteo"></p>

    {{-- ===================== Ya salieron ===================== --}}
    @if ($listas->isNotEmpty())
        <x-ui.card class="pr-salieron-card" id="prSalieron" style="margin-top:18px; scroll-margin-top:80px;">
            <x-ui.section-title style="margin:0 0 4px;">Salieron de procesos</x-ui.section-title>
            <p class="campo-nota" style="margin:0 0 12px;">
                Pasaron su verificación y ya cuentan como stock disponible.
            </p>

            {{-- En rejilla: una lista de una sola columna dejaba media
                 pantalla vacía y alargaba la página. --}}
            <div class="pr-listos">
            @foreach ($listas as $pieza)
                <div class="pr-listo">
                    <span style="font-family:ui-monospace,Consolas,monospace; font-weight:700; font-size:13px;">{{ $pieza->no_serie ?: $pieza->codigo }}
                        <span style="font-weight:400; font-size:11px; color:var(--muted);">{{ $pieza->codigo }}</span></span>
                    <span style="flex:1; min-width:0; color:var(--muted); font-size:13.5px;">
                        {{ trim(collect([$pieza->producto?->tipo_equipo, $pieza->producto?->marca, $pieza->producto?->modelo])->filter()->implode(' ')) ?: 'Equipo' }}
                    </span>
                    <span class="badge badge--ok">Disponible</span>
                </div>
            @endforeach
            </div>
        </x-ui.card>
    @endif

    @if ($esAdmin)
        {{-- ===================== Asignar (solo administradores) ===================== --}}
        <dialog class="as-modal" id="asModal" aria-labelledby="asTitulo">
            <form method="POST" action="" id="asForm" class="as">
                @csrf
                <input type="hidden" name="user_id" id="asUser">

                <header class="as-cab">
                    <div>
                        <h2 id="asTitulo">Asignar pieza</h2>
                        <p><b id="asPieza"></b> <span id="asDetalle"></span></p>
                    </div>
                    <button type="button" class="as-x" data-as-cerrar aria-label="Cerrar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </header>

                <label class="as-buscar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search" id="asBuscar" placeholder="Buscar persona" autocomplete="off" data-no-mayus>
                </label>

                <div class="as-lista" id="asLista" role="listbox" aria-label="Personas">
                    @php $grupoAnterior = null; @endphp
                    @foreach ($personas as $p)
                        @php
                            $grupo = $p['trabaja'] ? 'Trabajan en procesos' : 'Otras personas';
                            $ini = collect(preg_split('/\s+/', trim($p['nombre'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        @endphp
                        @if ($grupo !== $grupoAnterior)
                            <p class="as-grupo" data-as-grupo>{{ $grupo }}</p>
                            @php $grupoAnterior = $grupo; @endphp
                        @endif
                        <button type="button" class="as-persona" role="option" aria-selected="false"
                                data-id="{{ $p['id'] }}" data-buscar="{{ mb_strtolower($p['nombre'].' '.$p['puesto']) }}">
                            <span class="as-ava">
                                @if ($p['foto'])<img src="{{ $p['foto'] }}" alt="" loading="lazy">@else{{ $ini }}@endif
                            </span>
                            <span class="as-txt">
                                <strong>{{ $p['nombre'] }}</strong>
                                <small>{{ $p['puesto'] }}</small>
                            </span>
                            <span class="as-actual">Actual</span>
                            <span class="as-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                        </button>
                    @endforeach
                    <p class="as-nada" id="asNada" hidden>Nadie coincide con la búsqueda.</p>
                </div>

                <footer class="as-pie">
                    <button type="button" class="as-btn" data-as-cerrar>Cancelar</button>
                    <button type="submit" class="as-btn as-btn--ok" id="asOk" disabled>Asignar</button>
                </footer>
            </form>
        </dialog>
    @endif

    <style>
        /* =====================================================================
           Procesos: una cola por proceso, lado a lado en escritorio y
           apiladas en el teléfono. Diseño plano con los tokens del panel.
           ===================================================================== */
        .pr-colas { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:16px; align-items:start; }

        .pr-cola { --c:var(--primary); --c-soft:var(--primary-soft);
                   display:flex; flex-direction:column; min-width:0; overflow:hidden;
                   border:1px solid var(--border); border-top:3px solid var(--c); border-radius:14px; background:var(--surface-2); }
        .pr-cola[data-color="ambar"] { --c:#d97706; --c-soft:rgba(217,119,6,.12); }
        .pr-cola[data-color="verde"] { --c:var(--green); --c-soft:var(--green-soft); }

        .pr-cola-cab { display:flex; align-items:center; gap:10px; padding:14px 16px; background:var(--surface); border-bottom:1px solid var(--border); }
        .pr-cola-cab h3 { flex:1; margin:0; color:var(--text); font-size:15px; font-weight:700; letter-spacing:-.01em; }
        .pr-cola-n { min-width:28px; padding:2px 9px; border-radius:999px; background:var(--c-soft); color:var(--c);
                     font-size:12.5px; font-weight:700; text-align:center; font-variant-numeric:tabular-nums; }

        .pr-cola-list { display:flex; flex-direction:column; gap:10px; max-height:700px; min-height:0; padding:12px;
                        overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; scrollbar-color:var(--border) transparent; }
        .pr-cola-list::-webkit-scrollbar { width:6px; }
        .pr-cola-list::-webkit-scrollbar-thumb { border-radius:6px; background:var(--border); }

        /* ---------- Tarjeta de pieza ---------- */
        .pr-card { position:relative; flex:0 0 auto; padding:14px 15px 15px; border:1px solid var(--border); border-radius:12px;
                   background:var(--surface); transition:border-color .15s ease, box-shadow .15s ease; }
        .pr-card:hover { border-color:color-mix(in srgb, var(--c) 40%, var(--border)); box-shadow:0 6px 18px rgba(17,24,39,.07); }
        :root[data-theme="dark"] .pr-card:hover { box-shadow:0 6px 18px rgba(0,0,0,.35); }
        /* Detenida una semana o más: una raya roja a la izquierda. */
        .pr-card.is-atorada { border-left:3px solid var(--danger); padding-left:13px; }

        .pr-card-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .pr-serie { min-width:0; overflow:hidden; color:var(--text); font-family:ui-monospace,Consolas,monospace;
                    font-size:14px; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }
        .pr-estado { flex:0 0 auto; padding:3px 9px; border-radius:999px; background:var(--surface-2); color:var(--muted);
                     font-size:11.5px; font-weight:600; }
        .pr-estado.en-curso { background:var(--primary-soft); color:var(--primary); }

        .pr-tipo { margin-top:6px; color:var(--text); font-size:13.5px; font-weight:600; line-height:1.35; overflow-wrap:anywhere; }
        .pr-marca { margin-top:1px; color:var(--muted); font-size:12.5px; line-height:1.4; overflow-wrap:anywhere; }
        .pr-codigo { display:inline-block; margin-top:7px; padding:2px 7px; border-radius:6px; background:var(--surface-2);
                     color:var(--muted); font-family:ui-monospace,Consolas,monospace; font-size:11px; }

        .pr-motivo { margin:12px 0 0; padding:9px 12px; border-left:3px solid var(--c); border-radius:0 8px 8px 0;
                     background:var(--c-soft); color:var(--text); font-size:12.5px; line-height:1.45; overflow-wrap:anywhere; }

        .pr-datos { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:10px; margin:12px 0 0; padding-top:12px;
                    border-top:1px solid var(--border); }
        .pr-datos > div { min-width:0; }
        .pr-datos dt { color:var(--muted); font-size:11px; font-weight:600; letter-spacing:.03em; text-transform:uppercase; }
        .pr-datos dd { margin:3px 0 0; color:var(--text); font-size:13px; font-weight:600; line-height:1.3; overflow-wrap:anywhere; }
        .pr-datos dd.pr-tenue { color:var(--muted); font-weight:500; }
        .pr-alerta { color:var(--danger) !important; font-weight:700; }

        .pr-accion { display:flex; align-items:center; justify-content:center; height:38px; margin-top:14px; border-radius:10px;
                     background:var(--primary-soft); color:var(--primary); font-size:13.5px; font-weight:700; text-decoration:none;
                     transition:background .15s ease, color .15s ease; }
        .pr-accion:hover, .pr-accion.en-curso { background:var(--primary); color:#fff; }
        .pr-accion.en-curso:hover { background:var(--primary-strong); }
        .pr-accion:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }

        .pr-cola-vacia { display:flex; align-items:center; justify-content:center; min-height:160px; margin:0; padding:20px;
                         border:1px dashed var(--border); border-radius:12px; color:var(--muted); font-size:13px; text-align:center; }
        .pr-cola-vacia[hidden] { display:none; }

        /* ---------- Ya salieron ---------- */
        .pr-salieron-card .section-title { font-size:15px; font-weight:700; }
        .pr-listos { display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 260px), 1fr)); gap:8px; }
        .pr-listo { display:flex; align-items:center; gap:10px; min-width:0; padding:10px 12px;
                    border:1px solid var(--border); border-radius:10px; background:var(--surface); }
        .pr-listo > span:nth-child(2) { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

        /* ---------- Pie de tarjeta y botón de asignar ---------- */
        .pr-pie { display:flex; gap:8px; margin-top:14px; }
        .pr-pie .pr-accion { flex:1; margin-top:0; }
        .pr-asignar { display:inline-flex; align-items:center; gap:6px; height:38px; padding:0 12px; border:1px solid var(--border);
                      border-radius:10px; background:var(--surface); color:var(--text); font:inherit; font-size:13px; font-weight:600;
                      cursor:pointer; transition:border-color .15s ease, background .15s ease; }
        .pr-asignar:hover { border-color:var(--primary); color:var(--primary); }
        .pr-asignar:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }
        .pr-asignar svg { width:16px; height:16px; }

        /* ---------- Cabecera de cola ---------- */
        .pr-cola-tit { flex:1; min-width:0; }
        .pr-cola-tit h3 { margin:0; color:var(--text); font-size:15px; font-weight:700; letter-spacing:-.01em; }
        .pr-cola-sub { display:block; margin-top:2px; color:var(--muted); font-size:12px; }
        .pr-cola-flecha { display:none; width:18px; height:18px; color:var(--muted); transition:transform .25s ease; }

        /* ---------- Modal de asignar ---------- */
        .as-modal { width:min(440px, calc(100vw - 24px)); max-height:min(640px, calc(100dvh - 24px)); padding:0; border:0; border-radius:20px;
                    background:var(--surface); color:var(--text); box-shadow:0 24px 60px -12px rgba(17,24,39,.35); overflow:hidden; }
        .as-modal::backdrop { background:rgba(15,23,42,.45); backdrop-filter:blur(3px); }
        .as-modal[open] { animation:asEntra .22s cubic-bezier(.2,.8,.2,1); }
        .as-modal[open]::backdrop { animation:asFondo .22s ease; }
        @keyframes asEntra { from { opacity:0; transform:translateY(12px) scale(.98); } }
        @keyframes asFondo { from { opacity:0; } }
        .as { display:flex; flex-direction:column; max-height:inherit; }
        .as-cab { display:flex; align-items:flex-start; gap:12px; padding:20px 20px 12px; }
        .as-cab > div { flex:1; min-width:0; }
        .as-cab h2 { margin:0; font-size:17px; font-weight:700; letter-spacing:-.01em; }
        .as-cab p { margin:4px 0 0; color:var(--muted); font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .as-cab p b { color:var(--text); font-family:ui-monospace,Consolas,monospace; font-weight:700; }
        .as-x { display:grid; place-items:center; width:32px; height:32px; border:0; border-radius:10px; background:var(--surface-2);
                color:var(--muted); cursor:pointer; }
        .as-x:hover { color:var(--text); }
        .as-x svg { width:16px; height:16px; }
        .as-buscar { display:flex; align-items:center; gap:8px; margin:0 20px 8px; padding:0 12px; height:40px; border:1px solid var(--border);
                     border-radius:12px; background:var(--surface-2); transition:border-color .15s, box-shadow .15s; }
        .as-buscar:focus-within { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); background:var(--surface); }
        .as-buscar svg { width:16px; height:16px; color:var(--muted); flex:0 0 auto; }
        .as-buscar input { flex:1; min-width:0; height:100%; border:0; background:none; color:var(--text); font:inherit; font-size:14px; outline:none; }
        .as-lista { flex:1; min-height:0; overflow-y:auto; padding:4px 12px 8px; overscroll-behavior:contain; }
        .as-grupo { margin:10px 8px 4px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
        .as-persona { display:flex; align-items:center; gap:12px; width:100%; padding:8px; border:0; border-radius:12px; background:none;
                      color:inherit; font:inherit; text-align:left; cursor:pointer; transition:background .12s ease; }
        .as-persona:hover { background:var(--surface-2); }
        .as-persona:focus-visible { outline:2px solid var(--primary); outline-offset:-2px; }
        .as-persona[aria-selected="true"] { background:var(--primary-soft); }
        .as-ava { display:grid; place-items:center; flex:0 0 auto; width:38px; height:38px; overflow:hidden; border-radius:50%;
                  background:var(--surface-2); color:var(--muted); font-size:13px; font-weight:700; }
        .as-ava img { width:100%; height:100%; object-fit:cover; }
        .as-txt { flex:1; min-width:0; }
        .as-txt strong { display:block; overflow:hidden; font-size:14px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
        .as-txt small { display:block; overflow:hidden; color:var(--muted); font-size:12px; text-overflow:ellipsis; white-space:nowrap; }
        .as-actual { display:none; padding:2px 8px; border-radius:999px; background:var(--surface-2); color:var(--muted); font-size:11px; font-weight:700; }
        .as-persona.es-actual .as-actual { display:inline-block; }
        .as-check { display:grid; place-items:center; flex:0 0 auto; width:22px; height:22px; border:1.5px solid var(--border); border-radius:50%;
                    color:#fff; transition:background .15s, border-color .15s; }
        .as-check svg { width:12px; height:12px; opacity:0; transform:scale(.5); transition:opacity .15s, transform .15s; }
        .as-persona[aria-selected="true"] .as-check { border-color:var(--primary); background:var(--primary); }
        .as-persona[aria-selected="true"] .as-check svg { opacity:1; transform:none; }
        .as-nada { margin:24px 0; color:var(--muted); font-size:13px; text-align:center; }
        .as-pie { display:flex; gap:8px; padding:12px 20px 18px; border-top:1px solid var(--border); }
        .as-btn { flex:1; height:42px; border:1px solid var(--border); border-radius:12px; background:var(--surface); color:var(--text);
                  font:inherit; font-size:14px; font-weight:600; cursor:pointer; }
        .as-btn:hover { background:var(--surface-2); }
        .as-btn--ok { border-color:var(--primary); background:var(--primary); color:#fff; }
        .as-btn--ok:hover { background:var(--primary-strong); }
        .as-btn--ok:disabled { opacity:.45; cursor:not-allowed; }
        @media (max-width:520px) {
            .as-modal { width:100vw; max-width:100vw; max-height:88dvh; margin:auto 0 0; border-radius:20px 20px 0 0; }
            @keyframes asEntra { from { transform:translateY(100%); } }
        }

        @media (max-width:1100px) { .pr-colas { grid-template-columns:repeat(2, minmax(0,1fr)); } }
        @media (max-width:700px) {
            .pr-colas { grid-template-columns:1fr; }
            .pr-cola-list { height:auto; max-height:none; overflow:visible; }
            /* En el celular cada cola es un acordeón: se toca la cabecera
               y se abre todo lo que hay por hacer en ese proceso. */
            .pr-cola-cab { cursor:pointer; user-select:none; -webkit-tap-highlight-color:transparent; }
            .pr-cola-cab:active { background:var(--surface-2); }
            .pr-cola:not(.is-open) .pr-cola-cab { border-bottom:0; }
            .pr-cola:not(.is-open) .pr-cola-list { display:none; }
            .pr-cola-flecha { display:block; }
            .pr-cola.is-open .pr-cola-flecha { transform:rotate(180deg); }
            .pr-cola-sub { font-size:12.5px; }
        }
        @media (max-width:420px) { .pr-datos { grid-template-columns:repeat(2, minmax(0,1fr)); } .pr-datos > div:last-child { grid-column:1 / -1; } }
        @media (prefers-reduced-motion:reduce) { .pr-card, .pr-accion, .pr-cola-flecha { transition:none; } .as-modal[open], .as-modal[open]::backdrop { animation:none; } }
    </style>

    @include('partials.tabla-filtrable.estilos')

    @include('partials.tabla-filtrable.script', [
        'singular' => 'pieza',
        'plural' => 'piezas',
        'estadoCampo' => 'proceso',
        // Los accesos rápidos son alternativas: limpiar debe mostrar todo.
        'toggleInicial' => null,
        'etiquetas' => [
            'proceso' => 'Proceso',
            'avance' => 'Cómo va',
            'responsable' => 'Responsable',
            'condicion' => 'Condición',
            'atorada' => 'Detenidas +1 semana',
            'estado:mantenimiento' => 'Solo ingeniería',
            'estado:hojalateria' => 'Solo hojalatería',
        ],
    ])

    @push('scripts')
        <script>
        (function () {
            /*
            | El filtro compartido esconde las tarjetas una por una, pero no
            | sabe que están agrupadas por proceso. Aquí se ajusta lo que le
            | toca a cada cola: su contador, y esconderla entera cuando el
            | filtro no le deja nada.
            |
            | Se engancha a los mismos controles y corre después, en el
            | siguiente tick, para leer el resultado ya aplicado.
            */
            const colas = Array.from(document.querySelectorAll('[data-cola]'));
            if (!colas.length) return;

            function ajustar() {
                colas.forEach(function (cola) {
                    const tarjetas = Array.from(cola.querySelectorAll('.f-row'));
                    const visibles = tarjetas.filter(t => t.style.display !== 'none');

                    const contador = cola.querySelector('[data-cola-n]');
                    if (contador) contador.textContent = visibles.length;

                    // El aviso de "ninguna coincide" solo cuando hay tarjetas
                    // pero el filtro las escondió todas.
                    const aviso = cola.querySelector('[data-cola-filtrada]');
                    if (aviso) aviso.hidden = ! (tarjetas.length > 0 && visibles.length === 0);
                });
            }

            const barra = document.querySelector('.f-toolbar');

            ['input', 'change', 'click'].forEach(function (evento) {
                barra?.addEventListener(evento, () => setTimeout(ajustar, 0));
            });

            document.addEventListener('click', function (e) {
                if (e.target.closest('[data-limpiar-filtros]')) setTimeout(ajustar, 0);
            });

            ajustar();

            /* ---------- Celular: tocar un proceso abre su cola ---------- */
            const movil = window.matchMedia('(max-width:700px)');
            colas.forEach(function (cola) {
                const cab = cola.querySelector('[data-cola-tgl]');
                if (!cab) return;
                cab.setAttribute('tabindex', '0');
                function alternar() {
                    if (!movil.matches) return;
                    const abrir = !cola.classList.contains('is-open');
                    // Una a la vez: la que se abre es la que se va a trabajar.
                    colas.forEach(c => c.classList.toggle('is-open', c === cola && abrir));
                    if (abrir) setTimeout(() => cola.scrollIntoView({ behavior: 'smooth', block: 'start' }), 30);
                }
                cab.addEventListener('click', alternar);
                cab.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); alternar(); }
                });
            });
            // Un filtro o búsqueda abre las colas para que se vea el resultado.
            barra?.addEventListener('input', function () {
                if (movil.matches && document.getElementById('fBuscar')?.value.trim()) colas.forEach(c => c.classList.add('is-open'));
            });

            /* ---------- Asignar (solo administradores) ---------- */
            const modal = document.getElementById('asModal');
            if (!modal) return;
            const form = document.getElementById('asForm');
            const campo = document.getElementById('asUser');
            const ok = document.getElementById('asOk');
            const buscar = document.getElementById('asBuscar');
            const personas = Array.from(modal.querySelectorAll('.as-persona'));
            let actual = '';

            function elegir(btn) {
                personas.forEach(p => p.setAttribute('aria-selected', p === btn ? 'true' : 'false'));
                campo.value = btn ? btn.dataset.id : '';
                ok.disabled = !btn || btn.dataset.id === actual;
                ok.textContent = btn && btn.dataset.id === actual ? 'Ya la tiene' : 'Asignar' + (btn ? ' a ' + btn.querySelector('strong').textContent.split(' ')[0] : '');
            }
            function filtrar() {
                const q = buscar.value.trim().toLowerCase();
                let hay = 0;
                personas.forEach(p => { const si = !q || p.dataset.buscar.includes(q); p.hidden = !si; if (si) hay++; });
                modal.querySelectorAll('[data-as-grupo]').forEach(g => {
                    let n = g.nextElementSibling, alguno = false;
                    while (n && n.classList.contains('as-persona')) { if (!n.hidden) alguno = true; n = n.nextElementSibling; }
                    g.hidden = !alguno;
                });
                document.getElementById('asNada').hidden = hay > 0;
            }

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-asignar]');
                if (!btn) return;
                form.action = btn.dataset.asignar;
                actual = btn.dataset.actual || '';
                document.getElementById('asPieza').textContent = btn.dataset.pieza;
                document.getElementById('asDetalle').textContent = '· ' + btn.dataset.detalle;
                buscar.value = '';
                filtrar();
                personas.forEach(p => p.classList.toggle('es-actual', p.dataset.id === actual));
                elegir(null);
                modal.showModal();
                const sel = personas.find(p => p.dataset.id === actual);
                if (sel) sel.scrollIntoView({ block: 'nearest' });
                if (!movil.matches) buscar.focus();
            });
            personas.forEach(p => {
                p.addEventListener('click', () => elegir(p));
                p.addEventListener('dblclick', () => { elegir(p); if (!ok.disabled) form.requestSubmit(); });
            });
            buscar.addEventListener('input', filtrar);
            buscar.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const visibles = personas.filter(p => !p.hidden);
                if (visibles.length === 1) elegir(visibles[0]);
            });
            modal.querySelectorAll('[data-as-cerrar]').forEach(b => b.addEventListener('click', () => modal.close()));
            modal.addEventListener('click', e => { if (e.target === modal) modal.close(); });
            form.addEventListener('submit', function () { ok.disabled = true; ok.textContent = 'Asignando…'; });
        })();
        </script>
    @endpush
@endsection
