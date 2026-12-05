@extends('layouts.dashboard')

@section('title', 'Usuarios')
@section('page-title', 'Usuarios')
@section('page-sub', 'Quién entra al sistema y con qué rol')

@section('content')
    @if (session('status'))
        <x-ui.alert type="ok">{{ session('status') }}</x-ui.alert>
    @endif

    @php
        $pendientes = $users->filter(fn ($u) => $u->isPending());
        $activos = $users->filter(fn ($u) => ! $u->isPending() && ! $u->isBanned());
        $conectados = $users->filter(fn ($u) => ($activeCounts[$u->id] ?? 0) > 0);

        /*
        | Cada fila se arma una sola vez: los mismos datos alimentan la
        | credencial y los data-* que lee el filtro.
        */
        $filas = $users->map(function ($u) use ($activeCounts) {
            $partes = array_values(array_filter(explode(' ', trim($u->name))));
            $iniciales = count($partes) >= 2
                ? mb_strtoupper(mb_substr($partes[0], 0, 1).mb_substr($partes[1], 0, 1))
                : (count($partes) === 1 ? mb_strtoupper(mb_substr($partes[0], 0, 2)) : 'US');

            $estado = $u->isBanned() ? 'banned' : ($u->isPending() ? 'pending' : 'approved');
            $sesiones = $activeCounts[$u->id] ?? 0;

            return [
                'modelo' => $u,
                'iniciales' => $iniciales,
                'tinte' => 'a'.((crc32($iniciales) % 5) + 1),
                'estado' => $estado,
                'estadoTexto' => ['approved' => 'Activo', 'pending' => 'Pendiente', 'banned' => 'Baneado'][$estado],
                'puesto' => $u->position ?: ($u->is_admin ? 'Administrador' : 'Sin puesto'),
                'roles' => $u->roles->pluck('label'),
                'sesiones' => $sesiones,
                'contacto' => $u->phone ?: $u->email,
            ];
        });

        // Solo se ofrece filtrar por lo que de verdad existe en los datos.
        $puestos = $filas->pluck('puesto')->unique()->sort()->values();

        $datos = function (array $fila) use ($roles) {
            $attrs = [
                'data-buscar' => mb_strtolower(implode(' ', array_filter([
                    $fila['modelo']->name,
                    $fila['modelo']->email,
                    $fila['modelo']->payroll_number,
                    $fila['modelo']->phone,
                    $fila['puesto'],
                    $fila['roles']->implode(' '),
                ]))),
                // El valor legible, no el slug: es lo que acaba en los chips.
                'data-estado' => $fila['estadoTexto'],
                'data-puesto' => $fila['puesto'],
                'data-conectado' => $fila['sesiones'] > 0 ? '1' : '0',
                'data-telefono' => $fila['modelo']->phone ? '1' : '0',
                'data-nomina' => $fila['modelo']->payroll_number ? '1' : '0',
                'data-sinrol' => $fila['modelo']->roles->isEmpty() ? '1' : '0',
                'data-fecha' => $fila['modelo']->created_at?->format('Y-m-d') ?? '',
            ];

            /*
            | Un usuario puede tener varios roles, así que el rol no cabe en un
            | solo data-*: cada rol va como bandera propia y el filtro los
            | trata como preferencias (se pueden exigir varias a la vez).
            */
            foreach ($roles as $rol) {
                $attrs['data-rol'.$rol->id] = $fila['modelo']->roles->contains($rol->id) ? '1' : '0';
            }

            return $attrs;
        };

        // Acciones del menú de tres puntos, iguales en lista y en tarjetas.
        $acciones = fn ($fila) => view('admin.users.partials.acciones', ['fila' => $fila]);
    @endphp

    <div class="content-actions">
        <button type="button" class="btn" data-abrir-rh>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Completar datos
        </button>
    </div>

    @php
        // Gráficas de las tarjetas: salen de los mismos usuarios de la lista.
        $totalUsuarios = $users->count();
        $serieRegistrados = \App\Support\KpiSerie::mensual($users, 'created_at', acumulado: true);
        $seriePendientes = \App\Support\KpiSerie::mensual($pendientes, 'created_at');
        $pctActivos = \App\Support\KpiSerie::pct($activos->count(), $totalUsuarios);
        $pctConectados = \App\Support\KpiSerie::pct($conectados->count(), $activos->count());
    @endphp

    {{-- ===================== Métricas ===================== --}}
    <div class="kpi-row">
        <x-ui.kpi :value="$totalUsuarios" label="Usuarios registrados" color="blue" grafica="linea" :serie="$serieRegistrados"
                  :filtro="['estado' => []]" titulo="Ver todos los usuarios">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$pendientes->count()" label="Pendientes de aprobar" color="amber" grafica="barras" :serie="$seriePendientes"
                  :filtro="['checks' => ['estado' => ['Pendiente']]]" titulo="Ver solo los pendientes de aprobar">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$activos->count()" :label="'Con acceso · '.$pctActivos.'% del total'" color="green" grafica="dona"
                  :pct="$pctActivos" :leyenda-num="$totalUsuarios" leyenda="registrados"
                  :filtro="['checks' => ['estado' => ['Activo']]]" titulo="Ver solo los usuarios con acceso">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6L9 17l-5-5"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="$conectados->count()" label="Conectados ahora" color="blue" grafica="dona"
                  :pct="$pctConectados" :leyenda-num="$activos->count()" leyenda="con acceso"
                  :filtro="['estado' => ['1']]" titulo="Ver solo los conectados ahora">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></x-slot:icon>
        </x-ui.kpi>
    </div>

    {{-- ===================== Búsqueda y filtros ===================== --}}
    <div class="f-toolbar">
        <div class="f-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="fBuscar" placeholder="Buscar por nombre, correo, nómina, teléfono o rol" autocomplete="off">
        </div>

        <div class="flt" data-flt>
            <button type="button" class="flt-btn" data-flt-toggle aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filtros
                <span class="flt-count" data-flt-count hidden>0</span>
            </button>

            <div class="flt-panel" data-flt-panel hidden>
                <div class="flt-group">
                    <h4>Estado</h4>
                    <label class="flt-opt">
                        <span class="flt-dot c3"></span>
                        <span class="flt-opt-txt">Activo</span>
                        <input type="checkbox" data-f="estado" value="Activo">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-dot c2"></span>
                        <span class="flt-opt-txt">Pendiente de aprobar</span>
                        <input type="checkbox" data-f="estado" value="Pendiente">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-dot c1"></span>
                        <span class="flt-opt-txt">Baneado</span>
                        <input type="checkbox" data-f="estado" value="Baneado">
                    </label>
                </div>

                @if ($roles->isNotEmpty())
                    <div class="flt-group">
                        <h4>Rol</h4>
                        @foreach ($roles as $rol)
                            <label class="flt-opt">
                                <span class="flt-opt-txt">{{ $rol->label }}</span>
                                <input type="checkbox" data-f="pref" value="rol{{ $rol->id }}">
                            </label>
                        @endforeach
                        <label class="flt-opt">
                            <span class="flt-opt-txt">Sin rol asignado</span>
                            <input type="checkbox" data-f="pref" value="sinrol">
                        </label>
                    </div>
                @endif

                @if ($puestos->isNotEmpty())
                    <div class="flt-group">
                        <h4>Puesto</h4>
                        @foreach ($puestos as $puesto)
                            <label class="flt-opt">
                                <span class="flt-opt-txt">{{ $puesto }}</span>
                                <input type="checkbox" data-f="puesto" value="{{ $puesto }}">
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="flt-group">
                    <h4>Ficha</h4>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Con teléfono</span>
                        <input type="checkbox" data-f="pref" value="telefono">
                    </label>
                    <label class="flt-opt">
                        <span class="flt-opt-txt">Con número de nómina</span>
                        <input type="checkbox" data-f="pref" value="nomina">
                    </label>
                </div>

                <div class="flt-group">
                    <h4>Fecha de alta</h4>
                    <div class="flt-fechas">
                        <input type="date" data-f="desde" aria-label="Alta desde">
                        <input type="date" data-f="hasta" aria-label="Alta hasta">
                    </div>
                </div>
            </div>
        </div>

        {{-- Accesos rápidos: quién está en el sistema en este momento.
             data-f="estado" para que las tarjetas los enciendan; comparan data-conectado. --}}
        <div class="flt-toggles" role="group" aria-label="Sesión">
            <button type="button" class="flt-tgl" data-f="estado" data-valor="1" title="Solo conectados ahora" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            </button>
            <button type="button" class="flt-tgl" data-f="estado" data-valor="0" title="Solo sin sesión" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 3h20v14H2z"/><line x1="3" y1="3" x2="21" y2="17"/><path d="M8 21h8"/></svg>
            </button>
        </div>

        <button type="button" class="flt-btn flt-btn--icon" id="fLimpiar" title="Limpiar todos los filtros" aria-label="Limpiar filtros">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 3H2l8 9.46V19l4 2v-8.54"/><line x1="16" y1="5" x2="22" y2="11"/><line x1="22" y1="5" x2="16" y2="11"/></svg>
        </button>

    </div>

    <div class="flt-chips" id="fChips" hidden></div>

    {{-- ===================== Credenciales ===================== --}}
    <div class="us-creds">
        @forelse ($filas as $fila)
            @php $u = $fila['modelo']; $idCred = $u->payroll_number ?: str_pad((string) $u->id, 6, '0', STR_PAD_LEFT); @endphp
            <article class="us-cred f-row" @foreach ($datos($fila) as $attr => $valor) {{ $attr }}="{{ $valor }}" @endforeach>
                <span class="us-cinta" aria-hidden="true"></span>
                <div class="us-cara">
                    <div class="us-cab">
                        <span class="us-ranura" aria-hidden="true"></span>
                        <img src="{{ asset('images/medibuy-emblema.png') }}" alt="" width="26" height="30" loading="lazy">
                        <span>GRUPO MEDIBUY</span>
                    </div>

                    <div class="us-foto">
                        <div>
                            @if ($u->avatar)
                                <img src="{{ $u->avatarUrl() }}" alt="" loading="lazy" style="object-position:{{ $u->avatarFoco() }};">
                            @else
                                <span class="avatar {{ $fila['tinte'] }}">{{ $fila['iniciales'] }}</span>
                            @endif
                        </div>
                        @if ($fila['sesiones'] > 0)
                            <span class="us-online" title="Conectado ahora"></span>
                        @endif
                    </div>

                    <div class="us-cuerpo">
                        <h3 class="us-nombre"><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a></h3>
                        <p class="us-puesto">{{ $fila['puesto'] }}</p>
                        <div class="us-chips">
                            <span class="us-estado {{ $fila['estado'] }}">{{ $fila['estadoTexto'] }}</span>
                            @forelse ($fila['roles'] as $etiqueta)
                                <span class="us-rol">{{ $etiqueta }}</span>
                            @empty
                                <span class="us-rol tenue">Sin rol</span>
                            @endforelse
                        </div>

                        <dl class="us-datos">
                            <div><dt>Nómina</dt><dd class="mono {{ $u->payroll_number ? '' : 'tenue' }}">{{ $u->payroll_number ?: 'Sin asignar' }}</dd></div>
                            <div><dt>Teléfono</dt><dd class="mono {{ $u->phone ? '' : 'tenue' }}">{{ $u->phone ?: '—' }}</dd></div>
                            <div class="ancho"><dt>Correo</dt><dd>{{ $u->email }}</dd></div>
                        </dl>
                    </div>

                    <div class="us-pie">
                        <div class="us-barras" aria-hidden="true">
                            @foreach (str_split(substr(md5('mb-'.$u->id.'-'.$idCred), 0, 22)) as $h)<i style="width:{{ 1 + hexdec($h) % 3 }}px"></i>@endforeach
                        </div>
                        <span class="us-id">ID <b>{{ $idCred }}</b></span>
                        {{ $acciones($fila) }}
                    </div>
                </div>
            </article>
        @empty
            <div class="card" style="grid-column:1 / -1;">
                <div class="empty-state">
                    <span class="ico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </span>
                    <h3>Aún no hay usuarios</h3>
                    <p>Las cuentas aparecen aquí cuando alguien se registra.</p>
                </div>
            </div>
        @endforelse
    </div>

    <div class="card" id="fVacio" hidden>
        <div class="empty-state">
            <span class="ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </span>
            <h3>Ningún usuario coincide</h3>
            <p>Prueba a quitar algún filtro o a cambiar la búsqueda.</p>
            <button type="button" class="btn" data-limpiar-filtros>Limpiar filtros</button>
        </div>
    </div>

    <p class="f-conteo" id="fConteo"></p>

    @include('admin.users.partials.modal-rh')

    <style>
        /* Cada usuario es una credencial Grupo MediBuy, como en su ficha. */
        .us-creds { --mb-azul:#1b5a9e; --mb-azul-2:#2f7fd6; --mb-verde:#3f8a3a;
                    display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 250px), 1fr)); gap:30px 20px; padding-top:6px; }
        .us-creds.f-oculto { display:none; }

        .us-cred { position:relative; padding-top:22px; transform-origin:50% 0; transition:transform .35s cubic-bezier(.2,.8,.2,1); }
        .us-cred:hover { transform:translateY(-4px) rotate(-.6deg); }
        /* Con el menú abierto no se mueve: el menú es fijo y se desacomodaría. */
        .us-cred:has(.row-menu-pop:not([hidden])) { transform:none !important; z-index:5; }
        .us-cinta { position:absolute; top:0; left:50%; width:20px; height:30px; margin-left:-10px; border-radius:0 0 4px 4px;
                    background:linear-gradient(90deg, var(--mb-azul) 0 40%, var(--mb-verde) 40% 60%, var(--mb-azul) 60%); }
        .us-cara { position:relative; height:100%; display:flex; flex-direction:column; border:1px solid var(--border); border-radius:18px; background:var(--surface);
                   box-shadow:0 1px 2px rgba(17,24,39,.04), 0 14px 30px -18px rgba(17,24,39,.3); transition:box-shadow .35s ease, border-color .35s ease; }
        .us-cred:hover .us-cara { border-color:color-mix(in srgb, var(--mb-azul-2) 35%, var(--border)); box-shadow:0 22px 40px -20px rgba(27,90,158,.45); }
        :root[data-theme="dark"] .us-cara { box-shadow:0 14px 30px -18px rgba(0,0,0,.7); }

        .us-cab { position:relative; display:flex; align-items:center; gap:8px; height:78px; padding:20px 14px 0; border-radius:17px 17px 0 0; color:#fff;
                  font-size:11px; font-weight:800; letter-spacing:.14em; align-items:flex-start;
                  background:radial-gradient(120% 140% at 100% 0%, rgba(255,255,255,.18), transparent 55%),
                             repeating-linear-gradient(135deg, rgba(255,255,255,.05) 0 2px, transparent 2px 9px),
                             linear-gradient(135deg, var(--mb-azul), var(--mb-azul-2)); }
        .us-cab::after { content:''; position:absolute; left:0; right:0; bottom:0; height:3px; background:linear-gradient(90deg, var(--mb-verde) 0 33%, #fff 33% 36%, var(--mb-azul) 36%); }
        .us-cab img { width:26px; height:auto; padding:2px; border-radius:7px; background:#fff; }
        .us-cab > span:last-child { line-height:30px; }
        .us-ranura { position:absolute; top:8px; left:50%; width:38px; height:6px; margin-left:-19px; border-radius:999px; background:rgba(0,0,0,.28); }

        .us-foto { position:relative; z-index:1; width:84px; height:98px; margin:-34px auto 0; padding:3px; border-radius:16px; background:var(--surface);
                   box-shadow:0 8px 18px -10px rgba(17,24,39,.4); }
        .us-foto > div { width:100%; height:100%; overflow:hidden; border-radius:13px; }
        .us-foto img { display:block; width:100%; height:100%; object-fit:cover; }
        .us-foto .avatar { display:flex; align-items:center; justify-content:center; width:100%; height:100%; border-radius:0; font-size:26px; font-weight:800; }
        .us-online { position:absolute; right:-3px; bottom:-3px; width:16px; height:16px; border:3px solid var(--surface); border-radius:50%; background:#22c55e; }

        .us-cuerpo { flex:1; padding:12px 16px 0; text-align:center; }
        .us-nombre { margin:0; font-size:14.5px; font-weight:800; line-height:1.25; letter-spacing:-.005em; overflow-wrap:anywhere; }
        .us-nombre a { color:var(--text); text-decoration:none; }
        /* Toda la credencial abre la ficha; el menú queda por encima. */
        .us-nombre a::after { content:''; position:absolute; inset:0; border-radius:18px; }
        .us-nombre a:focus-visible { outline:none; }
        .us-nombre a:focus-visible::after { outline:2px solid var(--primary); outline-offset:3px; }
        .us-puesto { margin:5px 0 0; color:var(--mb-verde); font-size:10.5px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; }
        :root[data-theme="dark"] .us-puesto { color:#6cc463; }
        .us-chips { display:flex; flex-wrap:wrap; justify-content:center; gap:5px; margin-top:10px; }
        .us-estado, .us-rol { display:inline-flex; align-items:center; gap:5px; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; }
        .us-estado::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor; }
        .us-estado.approved { background:var(--green-soft); color:var(--green); }
        .us-estado.pending { background:rgba(245,158,11,.14); color:#b45309; }
        .us-estado.banned { background:var(--danger-soft); color:var(--danger); }
        .us-rol { background:var(--surface-2); color:var(--muted); }
        .us-rol.tenue { font-weight:600; }

        .us-datos { display:grid; grid-template-columns:1fr 1fr; gap:8px 10px; margin:12px 0 0; padding:12px 0 0; border-top:1px dashed var(--border); text-align:left; }
        .us-datos > div { min-width:0; }
        .us-datos .ancho { grid-column:1 / -1; }
        .us-datos dt { color:var(--muted); font-size:9.5px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; }
        .us-datos dd { margin:2px 0 0; overflow:hidden; color:var(--text); font-size:12.5px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
        .us-datos dd.mono { font-family:ui-monospace,Consolas,monospace; font-size:12px; }
        .us-datos dd.tenue { color:var(--muted); font-weight:500; }

        .us-pie { position:relative; z-index:2; display:flex; align-items:center; gap:10px; margin-top:12px; padding:9px 8px 9px 16px;
                  border-top:1px solid var(--border); border-radius:0 0 17px 17px; background:var(--surface-2); }
        .us-barras { display:flex; align-items:stretch; gap:1.5px; height:22px; }
        .us-barras i { display:block; border-radius:1px; background:var(--text); opacity:.8; }
        .us-id { flex:1; color:var(--muted); font-family:ui-monospace,Consolas,monospace; font-size:10px; letter-spacing:.1em; text-align:right; }
        .us-id b { color:var(--text); font-size:11.5px; }
        .us-pie .row-menu-btn { width:32px; height:32px; border:0; border-radius:9px; background:transparent; color:var(--muted); }
        .us-pie .row-menu-btn:hover, .us-pie .row-menu-btn[aria-expanded="true"] { background:var(--primary-soft); color:var(--primary); }
        .us-pie .row-menu-btn svg { transform:rotate(90deg); }

        @media (prefers-reduced-motion: reduce) { .us-cred, .us-cara { transition:none; } .us-cred:hover { transform:none; } }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script>
    (function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        function entrar() {
            var creds = document.querySelectorAll('.us-cred');
            if (!window.gsap || !creds.length) return;
            // Caen colgadas de su cinta, una tras otra; al terminar no queda ningún estilo puesto.
            gsap.from(creds, { y: -28, rotation: function (i) { return i % 2 ? 3 : -3; }, autoAlpha: 0, transformOrigin: '50% 0',
                duration: .9, ease: 'elastic.out(1, .55)', stagger: { each: .05, from: 'start' }, clearProps: 'all' });
        }
        var s = document.currentScript.previousElementSibling;
        if (window.gsap) entrar(); else if (s) s.addEventListener('load', entrar);
    })();
    </script>

    @include('partials.tabla-filtrable.estilos')

    @include('partials.tabla-filtrable.script', [
        'singular' => 'usuario',
        'plural' => 'usuarios',
        'estadoCampo' => 'conectado',
        // Los accesos rápidos son alternativas entre sí: al limpiar, ninguno.
        'toggleInicial' => null,
        'etiquetas' => collect($roles)->mapWithKeys(fn ($r) => ['rol'.$r->id => 'Rol: '.$r->label])->all() + [
            'estado' => 'Estado',
            'puesto' => 'Puesto',
            'telefono' => 'Con teléfono',
            'nomina' => 'Con nómina',
            'sinrol' => 'Sin rol asignado',
            'estado:1' => 'Solo conectados',
            'estado:0' => 'Solo sin sesión',
        ],
    ])
@endsection
