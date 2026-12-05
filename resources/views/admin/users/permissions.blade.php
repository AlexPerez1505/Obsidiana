@extends('layouts.dashboard')
@section('title', 'Permisos de '.$user->name)
@section('page-title', 'Permisos')
@section('page-sub', $user->name)

@php
    $partes = array_values(array_filter(explode(' ', trim($user->name))));
    $iniciales = mb_strtoupper(mb_substr($partes[0] ?? 'U', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
    $total = count(\App\Support\CatalogoPermisos::llaves());
@endphp

@section('content')
    <a class="link" href="{{ route('admin.users.show', $user) }}">← Volver a {{ $user->name }}</a>

    <form method="POST" action="{{ route('configuracion.usuarios.permisos.update', $user) }}" class="pm" id="pmForm" data-live="off">
        @csrf
        <input type="hidden" name="modo" value="efectivos">

        {{-- Encabezado --}}
        <header class="pm-cab">
            <span class="pm-avatar">
                @if ($user->avatar)
                    <img src="{{ $user->avatarUrl() }}" alt="" style="object-position:{{ $user->avatarFoco() }};">
                @else
                    {{ $iniciales }}
                @endif
            </span>
            <div class="pm-quien">
                <h2>{{ $user->name }}</h2>
                <p>
                    @forelse ($rolesActivos as $rol)
                        <span class="pm-rol">{{ $rol }}</span>
                    @empty
                        <span class="pm-sinrol">Sin rol: solo tiene lo que marques aquí</span>
                    @endforelse
                </p>
            </div>
            <div class="pm-resumen" aria-live="polite">
                <div><b data-cuenta="activos">{{ count($efectivos) }}</b><span>de {{ $total }} activos</span></div>
                <div class="es-extra"><b data-cuenta="extras">{{ count($extras) }}</b><span>extras</span></div>
                <div class="es-quitado"><b data-cuenta="quitados">{{ count($quitados) }}</b><span>quitados</span></div>
            </div>
        </header>

        <p class="pm-ayuda">
            Prende o apaga cada permiso. Si apagas uno que viene de su rol queda <span class="pm-tag es-quitado">Quitado</span>;
            si prendes uno que su rol no da queda como <span class="pm-tag es-extra">Extra</span>. Los demás siguen al rol.
        </p>

        {{-- Herramientas --}}
        <div class="pm-barra">
            <label class="pm-buscar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="pmBuscar" placeholder="Buscar permiso…" autocomplete="off">
            </label>
            <div class="pm-filtros" role="group" aria-label="Mostrar">
                <button type="button" data-ver="todos" class="active">Todos</button>
                <button type="button" data-ver="activos">Activos</button>
                <button type="button" data-ver="ajustados">Ajustados</button>
            </div>
        </div>

        {{-- Módulos --}}
        <div class="pm-modulos">
            @foreach ($grupos as $clave => $grupo)
                <section class="pm-modulo" data-modulo>
                    <div class="pm-mod-cab">
                        <button type="button" class="pm-mod-abrir" aria-expanded="true" data-abrir>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                            <span class="pm-mod-tit">{{ $grupo['titulo'] }}@if (! empty($grupo['descripcion']))<small>{{ $grupo['descripcion'] }}</small>@endif</span>
                            <span class="pm-mod-n" data-n></span>
                        </button>
                        <button type="button" class="pm-mod-todo" data-todo>Prender todos</button>
                    </div>
                    <ul class="pm-lista">
                        @foreach ($grupo['permisos'] as $llave => $texto)
                            @php $rol = in_array($llave, $heredados, true); $on = in_array($llave, $efectivos, true); @endphp
                            <li class="pm-item" data-rol="{{ $rol ? 1 : 0 }}" data-ini="{{ $on ? 1 : 0 }}" data-buscar="{{ mb_strtolower($texto.' '.$llave.' '.$grupo['titulo']) }}">
                                <label>
                                    <span class="pm-txt">
                                        <span class="pm-nombre">{{ $texto }}</span>
                                        <span class="pm-llave">{{ $llave }}</span>
                                    </span>
                                    <span class="pm-tag" data-tag>{{ $rol ? ($on ? 'Del rol' : 'Quitado') : ($on ? 'Extra' : '') }}</span>
                                    <input type="checkbox" class="pm-switch" name="permisos[]" value="{{ $llave }}" @checked($on)
                                           role="switch" aria-label="{{ $texto }}">
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            <p class="pm-vacio" id="pmVacio" hidden>Ningún permiso coincide con la búsqueda.</p>
        </div>

        {{-- Barra de guardado --}}
        <div class="pm-pie">
            <span class="pm-estado" id="pmEstado">Sin cambios</span>
            @if (count($extras) || count($quitados))
                <button type="submit" form="pmReset" class="pm-btn pm-btn--texto">Volver a lo del rol</button>
            @endif
            <button type="button" class="pm-btn pm-btn--ghost" id="pmDeshacer" disabled>Deshacer</button>
            <button type="submit" class="pm-btn pm-btn--primario" id="pmGuardar" disabled>Guardar cambios</button>
        </div>
    </form>

    @if (count($extras) || count($quitados))
        <form method="POST" action="{{ route('configuracion.usuarios.permisos.update', $user) }}" id="pmReset" hidden
              data-confirm="Se borran sus extras y quitados: tendrá solo lo que dan sus roles."
              data-confirm-title="Volver a lo del rol" data-confirm-ok="Restablecer">
            @csrf
            <input type="hidden" name="restablecer" value="1">
        </form>
    @endif

    <style>
        .pm { max-width:920px; margin:14px auto 0; padding-bottom:8px; }
        .pm-cab { display:flex; align-items:center; gap:16px; flex-wrap:wrap; padding:20px; border:1px solid var(--border); border-radius:18px; background:var(--surface); }
        .pm-avatar { flex:0 0 auto; display:flex; align-items:center; justify-content:center; width:54px; height:54px; overflow:hidden; border-radius:16px;
                     background:var(--primary-soft); color:var(--primary); font-size:18px; font-weight:800; }
        .pm-avatar img { width:100%; height:100%; object-fit:cover; }
        .pm-quien { flex:1; min-width:200px; }
        .pm-quien h2 { margin:0; color:var(--text); font-size:18px; font-weight:800; letter-spacing:-.01em; }
        .pm-quien p { display:flex; flex-wrap:wrap; gap:6px; margin:6px 0 0; }
        .pm-rol { padding:2px 10px; border-radius:999px; background:var(--surface-2); color:var(--text); font-size:12px; font-weight:700; }
        .pm-sinrol { color:var(--muted); font-size:12.5px; }
        .pm-resumen { display:flex; gap:6px; }
        .pm-resumen > div { min-width:74px; padding:8px 12px; border-radius:12px; background:var(--surface-2); text-align:center; }
        .pm-resumen b { display:block; color:var(--text); font-size:18px; font-variant-numeric:tabular-nums; }
        .pm-resumen span { color:var(--muted); font-size:11px; font-weight:600; }
        .pm-resumen .es-extra b { color:var(--primary); }
        .pm-resumen .es-quitado b { color:var(--danger); }

        .pm-ayuda { margin:14px 4px 0; color:var(--muted); font-size:13px; line-height:1.6; }

        .pm-barra { position:sticky; top:0; z-index:5; display:flex; gap:10px; flex-wrap:wrap; margin:16px 0 12px; padding:8px 0; background:var(--bg); }
        .pm-buscar { flex:1; min-width:200px; position:relative; }
        .pm-buscar svg { position:absolute; left:13px; top:50%; width:16px; height:16px; color:var(--muted); transform:translateY(-50%); }
        .pm-buscar input { width:100%; height:40px; box-sizing:border-box; padding:0 12px 0 38px; border:1px solid var(--border); border-radius:11px;
                           background:var(--surface); color:var(--text); font:inherit; font-size:14px; outline:none; }
        .pm-buscar input:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
        .pm-filtros { display:inline-flex; gap:2px; padding:3px; border:1px solid var(--border); border-radius:11px; background:var(--surface-2); }
        .pm-filtros button { height:32px; padding:0 13px; border:0; border-radius:8px; background:none; color:var(--muted); font:inherit; font-size:13px; font-weight:700; cursor:pointer; }
        .pm-filtros button.active { background:var(--surface); color:var(--text); box-shadow:0 1px 3px rgba(17,24,39,.1); }

        .pm-modulos { display:flex; flex-direction:column; gap:10px; }
        .pm-modulo { border:1px solid var(--border); border-radius:16px; background:var(--surface); overflow:hidden; }
        .pm-modulo[hidden] { display:none; }
        .pm-mod-cab { display:flex; align-items:center; gap:8px; padding:6px 10px 6px 6px; }
        .pm-mod-abrir { flex:1; display:flex; align-items:center; gap:10px; min-height:40px; padding:0 8px; border:0; border-radius:10px; background:none;
                        color:var(--text); font:inherit; text-align:left; cursor:pointer; }
        .pm-mod-abrir:hover { background:var(--surface-2); }
        .pm-mod-abrir svg { width:16px; height:16px; color:var(--muted); transition:transform .2s ease; }
        .pm-mod-abrir[aria-expanded="false"] svg { transform:rotate(-90deg); }
        .pm-mod-tit { font-size:14.5px; font-weight:800; }
        .pm-mod-tit small { margin-left:8px; color:var(--muted); font-size:12px; font-weight:500; }
        @media (max-width:640px) { .pm-mod-tit small { display:none; } }
        .pm-mod-n { padding:1px 9px; border-radius:999px; background:var(--surface-2); color:var(--muted); font-size:12px; font-weight:700; font-variant-numeric:tabular-nums; }
        .pm-mod-n.lleno { background:var(--green-soft); color:var(--green); }
        .pm-mod-todo { height:30px; padding:0 11px; border:0; border-radius:8px; background:none; color:var(--primary); font:inherit; font-size:12.5px; font-weight:700; cursor:pointer; }
        .pm-mod-todo:hover { background:var(--primary-soft); }

        .pm-lista { margin:0; padding:0 6px 6px; list-style:none; }
        .pm-lista[hidden] { display:none; }
        .pm-item[hidden] { display:none; }
        .pm-item label { display:flex; align-items:center; gap:12px; padding:10px 10px 10px 34px; border-radius:10px; cursor:pointer; transition:background .15s; }
        .pm-item label:hover { background:var(--surface-2); }
        .pm-item.cambiado label { background:color-mix(in srgb, var(--primary) 6%, transparent); }
        .pm-txt { flex:1; min-width:0; }
        .pm-nombre { display:block; color:var(--text); font-size:13.5px; font-weight:600; }
        .pm-llave { display:block; margin-top:1px; color:var(--muted); font-family:ui-monospace,Consolas,monospace; font-size:11px; }
        .pm-item:not(.on) .pm-nombre { color:var(--muted); }

        .pm-tag { flex:0 0 auto; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .pm-tag:empty { display:none; }
        .pm-tag, .pm-tag.es-rol { background:var(--surface-2); color:var(--muted); }
        .pm-tag.es-extra { background:var(--primary-soft); color:var(--primary); }
        .pm-tag.es-quitado { background:var(--danger-soft); color:var(--danger); }

        /* Interruptor */
        .pm-switch { appearance:none; -webkit-appearance:none; position:relative; flex:0 0 auto; width:40px; height:24px; margin:0; border-radius:999px;
                     background:var(--border); cursor:pointer; transition:background .2s ease; }
        .pm-switch::after { content:''; position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%; background:#fff;
                            box-shadow:0 1px 3px rgba(0,0,0,.25); transition:transform .2s cubic-bezier(.2,.8,.2,1); }
        .pm-switch:checked { background:var(--primary); }
        .pm-switch:checked::after { transform:translateX(16px); }
        .pm-switch:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }

        .pm-vacio { padding:30px; border:1px dashed var(--border); border-radius:16px; color:var(--muted); text-align:center; }

        .pm-pie { position:sticky; bottom:16px; z-index:40; display:flex; align-items:center; gap:8px; margin-top:16px;
                  padding:10px 10px 10px 18px; border:1px solid var(--border); border-radius:16px; background:var(--surface);
                  box-shadow:0 18px 40px -16px rgba(17,24,39,.35); }
        :root[data-theme="dark"] .pm-pie { box-shadow:0 18px 40px -16px rgba(0,0,0,.7); }
        .pm-estado { flex:1; color:var(--muted); font-size:13px; font-weight:600; }
        .pm-estado.hay { color:var(--primary); }
        .pm-btn { height:38px; padding:0 16px; border-radius:10px; font:inherit; font-size:13.5px; font-weight:700; cursor:pointer; transition:background .15s, opacity .15s; }
        .pm-btn:disabled { opacity:.45; cursor:default; }
        .pm-btn--primario { border:0; background:var(--primary); color:#fff; }
        .pm-btn--primario:not(:disabled):hover { background:var(--primary-strong); }
        .pm-btn--ghost { border:1px solid var(--border); background:var(--surface); color:var(--text); }
        .pm-btn--ghost:not(:disabled):hover { background:var(--surface-2); }
        .pm-btn--texto { border:0; background:none; color:var(--danger); }
        .pm-btn--texto:hover { background:var(--danger-soft); }

        @media (max-width:640px) {
            .pm-resumen { width:100%; } .pm-resumen > div { flex:1; }
            .pm-item label { padding-left:10px; }
            .pm-llave { display:none; }
            .pm-pie { flex-wrap:wrap; } .pm-estado { flex-basis:100%; }
            .pm-pie .pm-btn { flex:1; }
        }
        @media (prefers-reduced-motion:reduce) { .pm-switch, .pm-switch::after, .pm-mod-abrir svg { transition:none; } }
    </style>

    <script>
    (function () {
        var form = document.getElementById('pmForm');
        if (!form) return;
        var items = Array.prototype.slice.call(form.querySelectorAll('.pm-item'));
        var estado = document.getElementById('pmEstado');
        var guardar = document.getElementById('pmGuardar');
        var deshacer = document.getElementById('pmDeshacer');
        var buscar = document.getElementById('pmBuscar');
        var vacio = document.getElementById('pmVacio');
        var ver = 'todos';

        function pintarItem(li) {
            var on = li.querySelector('.pm-switch').checked;
            var rol = li.dataset.rol === '1';
            var tag = li.querySelector('[data-tag]');
            var tipo = rol ? (on ? 'rol' : 'quitado') : (on ? 'extra' : '');
            tag.textContent = { rol: 'Del rol', quitado: 'Quitado', extra: 'Extra', '': '' }[tipo];
            tag.className = 'pm-tag' + (tipo ? ' es-' + tipo : '');
            li.classList.toggle('on', on);
            li.classList.toggle('ajustado', tipo === 'quitado' || tipo === 'extra');
            li.classList.toggle('cambiado', on !== (li.dataset.ini === '1'));
        }

        function pintarTodo() {
            var activos = 0, extras = 0, quitados = 0, cambios = 0;
            items.forEach(function (li) {
                pintarItem(li);
                if (li.classList.contains('on')) activos++;
                if (li.querySelector('.es-extra')) extras++;
                if (li.querySelector('.es-quitado')) quitados++;
                if (li.classList.contains('cambiado')) cambios++;
            });
            form.querySelector('[data-cuenta="activos"]').textContent = activos;
            form.querySelector('[data-cuenta="extras"]').textContent = extras;
            form.querySelector('[data-cuenta="quitados"]').textContent = quitados;
            form.querySelectorAll('[data-modulo]').forEach(function (m) {
                var todos = m.querySelectorAll('.pm-item').length;
                var on = m.querySelectorAll('.pm-item.on').length;
                var n = m.querySelector('[data-n]');
                n.textContent = on + '/' + todos;
                n.classList.toggle('lleno', on === todos);
                m.querySelector('[data-todo]').textContent = on === todos ? 'Apagar todos' : 'Prender todos';
            });
            estado.textContent = cambios ? cambios + (cambios === 1 ? ' cambio sin guardar' : ' cambios sin guardar') : 'Sin cambios';
            estado.classList.toggle('hay', cambios > 0);
            guardar.disabled = deshacer.disabled = cambios === 0;
            filtrar();
        }

        function filtrar() {
            var q = (buscar.value || '').trim().toLowerCase();
            var visibles = 0;
            form.querySelectorAll('[data-modulo]').forEach(function (m) {
                var algo = false;
                m.querySelectorAll('.pm-item').forEach(function (li) {
                    var ok = (!q || li.dataset.buscar.indexOf(q) !== -1)
                        && (ver === 'todos' || (ver === 'activos' && li.classList.contains('on')) || (ver === 'ajustados' && li.classList.contains('ajustado')));
                    li.hidden = !ok;
                    if (ok) { algo = true; visibles++; }
                });
                m.hidden = !algo;
                // Al buscar se abren los módulos con resultados.
                if (q && algo) abrir(m, true);
            });
            vacio.hidden = visibles > 0;
        }

        function abrir(m, si) {
            m.querySelector('[data-abrir]').setAttribute('aria-expanded', si);
            m.querySelector('.pm-lista').hidden = !si;
        }

        form.addEventListener('change', function (e) { if (e.target.matches('.pm-switch')) pintarTodo(); });
        buscar.addEventListener('input', filtrar);

        form.querySelectorAll('[data-modulo]').forEach(function (m) {
            m.querySelector('[data-abrir]').addEventListener('click', function () {
                abrir(m, this.getAttribute('aria-expanded') !== 'true');
            });
            m.querySelector('[data-todo]').addEventListener('click', function () {
                var sw = m.querySelectorAll('.pm-item:not([hidden]) .pm-switch');
                var prender = Array.prototype.some.call(sw, function (s) { return !s.checked; });
                sw.forEach(function (s) { s.checked = prender; });
                abrir(m, true);
                pintarTodo();
            });
        });

        form.querySelectorAll('[data-ver]').forEach(function (b) {
            b.addEventListener('click', function () {
                ver = b.dataset.ver;
                form.querySelectorAll('[data-ver]').forEach(function (x) { x.classList.toggle('active', x === b); });
                filtrar();
            });
        });

        deshacer.addEventListener('click', function () {
            items.forEach(function (li) { li.querySelector('.pm-switch').checked = li.dataset.ini === '1'; });
            pintarTodo();
        });

        // Avisa antes de salir con cambios sin guardar.
        var enviando = false;
        form.addEventListener('submit', function () { enviando = true; });
        window.addEventListener('beforeunload', function (e) {
            if (!enviando && !guardar.disabled) { e.preventDefault(); e.returnValue = ''; }
        });

        pintarTodo();
        // Empiezan cerrados, menos los módulos donde esta cuenta tiene ajustes.
        form.querySelectorAll('[data-modulo]').forEach(function (m) { abrir(m, !!m.querySelector('.pm-item.ajustado')); });
    })();
    </script>
@endsection
