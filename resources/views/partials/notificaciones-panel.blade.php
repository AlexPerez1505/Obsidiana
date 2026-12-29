{{--
    Panel de NOTIFICACIONES EN VIVO (la campana del encabezado).

    - Columna fija a la derecha (340 px); en el celular es un cajón desde abajo.
    - Tarjetas apiladas: cada una es sticky con un "top" escalonado, así al
      bajar se quedan pegadas y la siguiente se encima como un mazo. La que
      queda tapada se encoge y se apaga poco a poco según el scroll; ya
      tapada del todo solo asoma su orilla, sin sombra (sumadas, las sombras
      de decenas de tarjetas se veían como una mancha negra).
    - En vivo: consulta cada 20 s; las nuevas entran arriba deslizándose y
      sale un aviso de 5 s abajo a la derecha.
    - Leer NO borra: la notificación queda como leída. Solo se borra cuando
      el usuario lo pide (una por una o "Borrar leídas").
--}}
@php
    $npSinLeer = auth()->user()?->unreadNotifications()->count() ?? 0;
@endphp

<button class="icon-btn np-campana" type="button" id="npCampana" aria-controls="npPanel" aria-expanded="false"
        aria-label="Notificaciones{{ $npSinLeer ? ' ('.$npSinLeer.' sin leer)' : '' }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
    <span class="np-badge" data-np-badge @if (! $npSinLeer) hidden @endif>{{ $npSinLeer > 99 ? '99+' : $npSinLeer }}</span>
</button>

@once
@push('scripts')
<div class="np-fondo" id="npFondo" hidden></div>
<aside class="np" id="npPanel" aria-label="Notificaciones" hidden
       data-url="{{ route('notificaciones.panel') }}"
       data-leer="{{ url('notificaciones/__ID__/leer') }}"
       data-noleida="{{ url('notificaciones/__ID__/no-leida') }}"
       data-borrar="{{ url('notificaciones/__ID__') }}"
       data-leertodas="{{ route('notificaciones.leerTodas') }}"
       data-borrarleidas="{{ route('notificaciones.borrarLeidas') }}">
    <div class="np-asa" aria-hidden="true"></div>
    <div class="np-scroll" data-np-scroll>
        {{-- 1. Destacada --}}
        <section class="np-card np-dest" data-np-fija>
            <div class="np-dest-cab">
                <span>Notificaciones de hoy</span>
                <button type="button" class="np-x" data-np-cerrar aria-label="Cerrar">×</button>
            </div>
            <div class="np-dest-caja">
                <div class="np-dest-num"><span data-np-total>0</span><small>sin leer</small></div>
                <div class="np-vivo"><i></i><span data-np-hora>—</span></div>
            </div>
            <button type="button" class="np-dest-pie" data-np-todas>
                <span>Ver todas las notificaciones</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 6 15 12 9 18"/></svg>
            </button>
        </section>

        {{-- 2. Contadores por tipo --}}
        <section class="np-card np-conts" data-np-fija>
            <h3 class="np-tit">Sin leer por tipo</h3>
            <div class="np-grid" data-np-contadores></div>
            <p class="np-resumen" data-np-sub></p>
            <div class="np-acc">
                <button type="button" class="np-link" data-np-leertodas>Marcar todas leídas</button>
                <button type="button" class="np-link np-link--gris" data-np-borrarleidas>Borrar leídas</button>
            </div>
        </section>

        {{-- 3. Feed --}}
        <div data-np-feed style="display:contents"></div>

        {{-- Última: vacío --}}
        <section class="np-card np-vacio" data-np-vacio hidden>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <b>Sin notificaciones nuevas</b>
            <span data-np-vacio-txt>Aquí aparecerán tus avisos en cuanto lleguen.</span>
        </section>
        <div class="np-relleno" aria-hidden="true"></div>
    </div>
</aside>
<div class="np-toasts" id="npToasts" aria-live="polite"></div>

<style>
    .np-campana { position:relative; }
    .np-badge { position:absolute; top:5px; right:4px; min-width:17px; height:17px; padding:0 4px; border-radius:9px; background:#e11d48; color:#fff;
                font-size:10.5px; font-weight:800; display:flex; align-items:center; justify-content:center; line-height:1; box-shadow:0 0 0 2px var(--surface, #fff); }
    .np-badge[hidden] { display:none; }
    .np-badge.np-pulso { animation:np-pulso .6s ease; }
    @keyframes np-pulso { 0% { transform:scale(1); } 40% { transform:scale(1.35); } 100% { transform:scale(1); } }

    .np-fondo { position:fixed; inset:0; z-index:1090; background:rgba(15,23,42,.22); }
    .np-fondo[hidden] { display:none; }
    .np { position:fixed; top:0; right:0; bottom:0; z-index:1100; width:356px; max-width:100vw; background:transparent;
          display:flex; flex-direction:column; transform:translateX(0); transition:transform .28s cubic-bezier(.2,.8,.2,1); }
    .np[hidden] { display:flex; transform:translateX(110%); visibility:hidden; transition:transform .24s ease, visibility 0s .24s; }
    .np-asa { display:none; }

    /* Sin contenedor: solo las tarjetas flotando sobre la pantalla. */
    .np-scroll { flex:1; min-height:0; overflow-y:auto; padding:12px 16px 12px 4px; scrollbar-width:none; overscroll-behavior:contain; }
    .np-scroll::-webkit-scrollbar { display:none; }
    .np-card { position:sticky; background:var(--surface, #fff); color:var(--text, #0f172a); border-radius:16px; padding:16px; margin-bottom:12px;
               box-shadow:0 8px 24px rgba(15,23,42,.14), 0 0 0 1px rgba(15,23,42,.04);
               transform-origin:50% 0; will-change:transform; transition:box-shadow .2s; }
    /* Al quedar tapada se apaga el contenido, no el fondo: así no se transparenta el mazo. */
    .np-card > * { opacity:var(--np-dim, 1); }
    .np-card.np-encima { box-shadow:0 -4px 14px -4px rgba(15,23,42,.12), 0 8px 24px rgba(15,23,42,.12), 0 0 0 1px rgba(15,23,42,.06); }
    .np-card.np-tapada { box-shadow:inset 0 0 0 1px rgba(15,23,42,.1); transition:none; pointer-events:none; }
    .np-card.np-tapada::before { opacity:0; }
    .np-relleno { height:40vh; }

    .np-dest { background:#FFE600; color:#1a1a1a; padding:0; overflow:hidden; }
    .np-dest-cab { display:flex; align-items:center; justify-content:space-between; padding:14px 16px 10px; font-size:15px; font-weight:700; }
    .np-x { border:0; background:rgba(0,0,0,.07); width:28px; height:28px; border-radius:50%; font-size:18px; line-height:1; cursor:pointer; color:inherit; }
    .np-dest-caja { margin:0 12px; background:rgba(0,0,0,.045); border-radius:10px; padding:18px 12px 14px; text-align:center; }
    .np-dest-num { display:flex; align-items:baseline; justify-content:center; gap:8px; }
    .np-dest-num span { font-size:50px; font-weight:800; line-height:1; letter-spacing:-.02em; font-variant-numeric:tabular-nums; }
    .np-dest-num small { font-size:15px; font-weight:600; opacity:.6; }
    .np-vivo { display:inline-flex; align-items:center; gap:7px; margin-top:10px; font-size:12.5px; font-weight:500; }
    .np-vivo i { width:9px; height:9px; border-radius:50%; background:#e11d48; box-shadow:0 0 0 3px rgba(225,29,72,.18); animation:np-latido 1.4s ease-in-out infinite; }
    @keyframes np-latido { 0%, 100% { opacity:1; } 50% { opacity:.35; } }
    .np-dest-pie { display:flex; width:100%; align-items:center; justify-content:space-between; margin-top:12px; padding:14px 16px; border:0; border-top:1px solid rgba(0,0,0,.1);
                   background:none; font:inherit; font-size:14px; font-weight:600; color:inherit; cursor:pointer; text-align:left; }
    .np-dest-pie svg { width:18px; height:18px; }
    .np-dest-pie:hover { background:rgba(0,0,0,.04); }

    .np-tit { margin:0 0 12px; font-size:15px; font-weight:700; }
    .np-link { border:0; background:none; padding:0; font:inherit; font-size:12.5px; font-weight:700; color:var(--primary, #2563eb); cursor:pointer; }
    .np-link--gris { color:var(--muted, #64748b); font-weight:600; }
    .np-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .np-cont { text-align:center; border:0; background:var(--surface-2, #f4f4f5); color:inherit; border-radius:8px; padding:12px 8px; cursor:pointer; font:inherit;
               box-shadow:inset 0 0 0 1.5px transparent; transition:box-shadow .15s; }
    .np-cont small { display:flex; align-items:center; justify-content:center; gap:6px; font-size:12.5px; color:var(--muted, #64748b); }
    .np-cont small i { width:7px; height:7px; border-radius:50%; flex:none; }
    .np-cont b { display:block; margin-top:4px; font-size:26px; font-weight:700; line-height:1.1; font-variant-numeric:tabular-nums; }
    .np-cont.activo { box-shadow:inset 0 0 0 1.5px currentColor; }
    .np-cont.cero b { color:var(--muted, #94a3b8); font-weight:500; }
    .np-resumen { margin:10px 0 0; font-size:12px; color:var(--muted, #64748b); text-align:center; }
    .np-acc { display:flex; justify-content:space-between; margin-top:12px; }

    .np-item { display:grid; grid-template-columns:36px 1fr; gap:12px; overflow:hidden; }
    .np-item::before { content:""; position:absolute; left:0; top:0; bottom:0; width:4px; border-radius:16px 0 0 16px; background:var(--np-color); opacity:0; }
    .np-item.nueva::before { opacity:1; }
    .np-ico { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:color-mix(in srgb, var(--np-color) 14%, transparent); color:var(--np-color); }
    .np-ico svg { width:18px; height:18px; }
    .np-cuerpo { min-width:0; }
    .np-cuerpo b { display:block; font-size:13.5px; font-weight:700; line-height:1.3; }
    .np-cuerpo p { margin:3px 0 0; font-size:12.5px; color:var(--muted, #64748b); line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .np-meta { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:6px; font-size:11.5px; color:var(--muted, #94a3b8); }
    .np-item:not(.nueva) .np-cuerpo b { font-weight:600; color:var(--text-2, #475569); }
    .np-botones { display:flex; gap:10px; opacity:0; transition:opacity .15s; }
    .np-item:hover .np-botones, .np-item:focus-within .np-botones { opacity:1; }
    .np-botones button, .np-botones a { border:0; background:none; padding:0; font:inherit; font-size:11.5px; font-weight:700; color:var(--primary, #2563eb); cursor:pointer; text-decoration:none; }
    .np-botones .np-del { color:var(--muted, #94a3b8); }
    .np-botones .np-del:hover { color:#dc2626; }
    .np-entra { animation:np-entra .45s cubic-bezier(.2,.8,.2,1); }
    @keyframes np-entra { from { opacity:0; transform:translateY(-14px); } to { opacity:1; transform:none; } }

    .np-vacio { text-align:center; padding:28px 16px; color:var(--muted, #94a3b8); display:flex; flex-direction:column; align-items:center; gap:6px; }
    .np-vacio svg { width:34px; height:34px; }
    .np-vacio b { color:var(--text-2, #475569); font-size:14px; }
    .np-vacio span { font-size:12.5px; }
    .np-vacio[hidden] { display:none; }

    .np-toasts { position:fixed; right:16px; bottom:16px; z-index:1200; display:flex; flex-direction:column; gap:8px; pointer-events:none; }
    .np-toast { pointer-events:auto; width:320px; max-width:calc(100vw - 32px); background:var(--surface, #fff); color:var(--text, #0f172a); border-radius:10px; padding:12px 14px;
                box-shadow:0 12px 32px rgba(15,23,42,.2), 0 0 0 1px rgba(15,23,42,.06); display:grid; grid-template-columns:32px 1fr auto; gap:10px; align-items:start;
                border-left:4px solid var(--np-color); animation:np-toast .35s cubic-bezier(.2,.8,.2,1); }
    .np-toast.sale { opacity:0; transform:translateY(8px); transition:opacity .25s, transform .25s; }
    .np-toast .np-ico { width:32px; height:32px; }
    .np-toast b { display:block; font-size:13px; }
    .np-toast p { margin:2px 0 0; font-size:12px; color:var(--muted, #64748b); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .np-toast a { font-size:12px; font-weight:700; color:var(--primary, #2563eb); text-decoration:none; white-space:nowrap; }
    @keyframes np-toast { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }

    @media (hover: none) { .np-botones { opacity:1; } }

    /* Celular: cajón desde abajo, conserva el apilado. */
    @media (max-width: 700px) {
        .np { top:auto; left:0; width:100%; height:88vh; }
        .np[hidden] { transform:translateY(105%); }
        .np-scroll { padding:10px 12px calc(12px + env(safe-area-inset-bottom)); }
        .np-toasts { left:12px; right:12px; bottom:12px; align-items:stretch; }
        .np-toast { width:auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .np, .np-card, .np-entra, .np-toast { transition:none !important; animation:none !important; }
        .np-vivo i { animation:none; }
    }
</style>

<script>
(function () {
    const panel = document.getElementById('npPanel');
    const fondo = document.getElementById('npFondo');
    const campana = document.getElementById('npCampana');
    if (!panel || !campana) return;

    const scroll = panel.querySelector('[data-np-scroll]');
    const feed = panel.querySelector('[data-np-feed]');
    const vacio = panel.querySelector('[data-np-vacio]');
    const vacioTxt = panel.querySelector('[data-np-vacio-txt]');
    const contadores = panel.querySelector('[data-np-contadores]');
    const badge = campana.querySelector('[data-np-badge]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const CADA = 20000;
    const ESCALON = 8, TOPE = 0, MAX_ESCALONES = 3, ORILLA = 26; // TOPE se suma al relleno del contenedor: 0 = cada tarjeta se queda donde nace.

    const ICONOS = {
        cotizaciones: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>',
        pedidos: '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.3 7 12 12 20.7 7"/><line x1="12" y1="22" x2="12" y2="12"/>',
        whatsapp: '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        mantenimientos: '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        pagos: '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
        stock: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        otros: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
    };
    const svg = t => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (ICONOS[t] || ICONOS.otros) + '</svg>';
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    let datos = null;
    let conocidas = null;        // ids ya vistos (para saber cuáles son nuevas)
    let filtro = null;           // tipo elegido en los contadores
    let soloSinLeer = false;
    let temporizador = null;

    function hace(iso) {
        const s = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000);
        if (s < 60) return 'ahora';
        const m = Math.floor(s / 60); if (m < 60) return 'hace ' + m + ' min';
        const h = Math.floor(m / 60); if (h < 24) return 'hace ' + h + ' h';
        const d = Math.floor(h / 24); if (d < 7) return 'hace ' + d + ' d';
        return new Date(iso).toLocaleDateString('es-MX', { day: '2-digit', month: 'short' });
    }

    function pedir(metodo, url) {
        return fetch(url, { method: metodo, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); });
    }
    const url = (clave, id) => panel.dataset[clave].replace('__ID__', encodeURIComponent(id));

    function pintarBadge(n) {
        const antes = badge.hidden ? 0 : parseInt(badge.textContent, 10) || 0;
        badge.hidden = n === 0;
        badge.textContent = n > 99 ? '99+' : n;
        campana.setAttribute('aria-label', 'Notificaciones' + (n ? ' (' + n + ' sin leer)' : ''));
        if (n > antes) { badge.classList.remove('np-pulso'); void badge.offsetWidth; badge.classList.add('np-pulso'); }
    }

    function pintarContadores() {
        const tipos = datos.tipos;
        contadores.innerHTML = Object.keys(datos.por_tipo).map(function (t) {
            const n = datos.por_tipo[t];
            return '<button type="button" class="np-cont' + (filtro === t ? ' activo' : '') + (n ? '' : ' cero') + '" data-tipo="' + t + '" style="color:' + (filtro === t ? tipos[t].color : 'inherit') + '">'
                + '<small><i style="background:' + tipos[t].color + '"></i>' + esc(tipos[t].nombre) + '</small><b>' + n + '</b></button>';
        }).join('');
    }

    function tarjeta(it, nueva) {
        const tipo = datos.tipos[it.tipo] || datos.tipos.otros;
        const el = document.createElement('article');
        el.className = 'np-card np-item' + (it.leida ? '' : ' nueva') + (nueva ? ' np-entra' : '');
        el.dataset.id = it.id;
        el.style.setProperty('--np-color', tipo.color);
        el.innerHTML = '<span class="np-ico">' + svg(it.tipo) + '</span>'
            + '<div class="np-cuerpo"><b>' + esc(it.titulo) + '</b>' + (it.texto ? '<p>' + esc(it.texto) + '</p>' : '')
            + '<div class="np-meta"><span title="' + esc(new Date(it.fecha).toLocaleString('es-MX')) + '">' + hace(it.fecha) + ' · ' + esc(tipo.nombre) + '</span>'
            + '<span class="np-botones">'
            + (it.leida ? '<button type="button" data-acc="noleida">No leída</button>' : '<button type="button" data-acc="leer">Marcar leída</button>')
            + '<a href="' + esc(it.abrir) + '">Abrir</a>'
            + '<button type="button" class="np-del" data-acc="borrar" aria-label="Borrar">Borrar</button>'
            + '</span></div></div>';
        return el;
    }

    function pintarFeed(nuevasIds) {
        const lista = datos.items.filter(it => (!filtro || it.tipo === filtro) && (!soloSinLeer || !it.leida));
        feed.innerHTML = '';
        lista.forEach(it => feed.appendChild(tarjeta(it, nuevasIds && nuevasIds.has(it.id))));
        vacio.hidden = lista.length > 0;
        vacioTxt.textContent = filtro
            ? 'No hay avisos de ' + (datos.tipos[filtro]?.nombre || 'este tipo').toLowerCase() + '.'
            : 'Aquí aparecerán tus avisos en cuanto lleguen.';
        acomodar();
    }

    function pintar(nuevasIds) {
        panel.querySelector('[data-np-total]').textContent = datos.sin_leer;
        panel.querySelector('[data-np-sub]').textContent = datos.hoy + ' llegaron hoy · ' + datos.total + ' en total';
        const ahora = new Date();
        panel.querySelector('[data-np-hora]').textContent = ahora.toLocaleDateString('es-MX', { day: 'numeric', month: 'long' }) + ', '
            + ahora.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        pintarBadge(datos.sin_leer);
        pintarContadores();
        pintarFeed(nuevasIds);
    }

    function avisar(it) {
        const tipo = datos.tipos[it.tipo] || datos.tipos.otros;
        const caja = document.getElementById('npToasts');
        const t = document.createElement('div');
        t.className = 'np-toast';
        t.style.setProperty('--np-color', tipo.color);
        t.innerHTML = '<span class="np-ico">' + svg(it.tipo) + '</span><div><b>' + esc(it.titulo) + '</b>' + (it.texto ? '<p>' + esc(it.texto) + '</p>' : '') + '</div><a href="' + esc(it.abrir) + '">Abrir</a>';
        caja.appendChild(t);
        setTimeout(() => { t.classList.add('sale'); setTimeout(() => t.remove(), 300); }, 5000);
    }

    async function cargar() {
        try {
            const r = await fetch(panel.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!r.ok) return;
            datos = await r.json();
        } catch (e) { return; }

        const nuevas = new Set();
        if (conocidas) {
            datos.items.forEach(it => { if (!conocidas.has(it.id) && !it.leida) nuevas.add(it.id); });
            datos.items.filter(it => nuevas.has(it.id)).slice(0, 3).reverse().forEach(avisar);
        }
        conocidas = new Set(datos.items.map(it => it.id));
        pintar(nuevas);
    }

    function programar() {
        clearTimeout(temporizador);
        temporizador = setTimeout(async function () { if (!document.hidden) await cargar(); programar(); }, CADA);
    }

    /* ---------- Apilado tipo mazo ---------- */
    function acomodar() {
        const cartas = scroll.querySelectorAll('.np-card');
        cartas.forEach(function (c, i) {
            c.style.top = (TOPE + Math.min(i, MAX_ESCALONES) * ESCALON) + 'px';
            c.style.zIndex = i + 1;
        });
        efecto();
    }

    let pendiente = false;
    function efecto() {
        if (pendiente) return;
        pendiente = true;
        requestAnimationFrame(function () {
            pendiente = false;
            const cartas = Array.from(scroll.querySelectorAll('.np-card:not([hidden])'));
            const tops = cartas.map(c => c.getBoundingClientRect());
            cartas.forEach(function (c, i) {
                const sig = tops[i + 1];
                const yo = tops[i];
                let t = 0;
                if (sig && yo.height > 0) {
                    // Cuánto de esta tarjeta ya tapó la siguiente (0 = nada, 1 = toda).
                    t = Math.min(1, Math.max(0, (yo.bottom - sig.top) / yo.height));
                }
                c.style.transform = t ? 'scale(' + (1 - 0.05 * t).toFixed(4) + ')' : '';
                c.style.setProperty('--np-dim', t ? (1 - 0.4 * t).toFixed(3) : '1');
                const encima = i > 0 && tops[i - 1] && (tops[i - 1].bottom - yo.top) > 4;
                c.classList.toggle('np-encima', encima);

                // Lo que queda detrás de la siguiente se recorta: así una tarjeta
                // alta no asoma por debajo y las sombras no se acumulan.
                const tapada = !!sig && sig.top - yo.top <= ESCALON + 2;
                c.classList.toggle('np-tapada', tapada);
                if (tapada) {
                    c.style.clipPath = 'inset(0 0 calc(100% - ' + (ORILLA + ESCALON) + 'px) 0)';
                } else if (t) {
                    c.style.clipPath = 'inset(-40px -40px ' + Math.max(0, yo.bottom - sig.top - ORILLA).toFixed(1) + 'px -40px)';
                } else {
                    c.style.clipPath = '';
                }
            });
        });
    }
    scroll.addEventListener('scroll', efecto, { passive: true });
    window.addEventListener('resize', efecto);

    /* ---------- Abrir / cerrar ---------- */
    function abrir() {
        panel.hidden = false;
        fondo.hidden = false;
        campana.setAttribute('aria-expanded', 'true');
        if (matchMedia('(max-width: 700px)').matches) document.body.style.overflow = 'hidden';
        cargar();
        setTimeout(() => panel.querySelector('[data-np-cerrar]')?.focus({ preventScroll: true }), 50);
    }
    function cerrar() {
        panel.hidden = true;
        fondo.hidden = true;
        campana.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }
    campana.addEventListener('click', e => { e.stopPropagation(); panel.hidden ? abrir() : cerrar(); });
    fondo.addEventListener('click', cerrar);
    panel.querySelector('[data-np-cerrar]').addEventListener('click', cerrar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) cerrar(); });

    // Cajón del celular: arrastrar la asa hacia abajo lo cierra.
    (function () {
        const asa = panel.querySelector('.np-asa');
        let y0 = null;
        asa.addEventListener('touchstart', e => { y0 = e.touches[0].clientY; }, { passive: true });
        asa.addEventListener('touchmove', e => { if (y0 !== null) panel.style.transform = 'translateY(' + Math.max(0, e.touches[0].clientY - y0) + 'px)'; }, { passive: true });
        asa.addEventListener('touchend', e => {
            const dy = (e.changedTouches[0].clientY - (y0 ?? 0)); y0 = null; panel.style.transform = '';
            if (dy > 90) cerrar();
        });
    })();

    /* ---------- Acciones ---------- */
    contadores.addEventListener('click', function (e) {
        const b = e.target.closest('[data-tipo]'); if (!b) return;
        filtro = filtro === b.dataset.tipo ? null : b.dataset.tipo;
        pintarContadores(); pintarFeed();
    });
    panel.querySelector('[data-np-todas]').addEventListener('click', function () {
        filtro = null; soloSinLeer = false; pintarContadores(); pintarFeed();
        const primera = feed.querySelector('.np-card');
        if (primera) scroll.scrollTo({ top: primera.offsetTop - 40, behavior: 'smooth' });
    });
    panel.querySelector('[data-np-leertodas]').addEventListener('click', async function () {
        if (!datos?.sin_leer) return;
        datos.items.forEach(it => it.leida = true);
        Object.keys(datos.por_tipo).forEach(k => datos.por_tipo[k] = 0);
        datos.sin_leer = 0; pintar();
        try { await pedir('POST', panel.dataset.leertodas); } catch (e) {}
        cargar();
    });
    panel.querySelector('[data-np-borrarleidas]').addEventListener('click', async function () {
        const leidas = datos?.items.filter(it => it.leida).length || 0;
        if (!leidas) { window.showToast && window.showToast('No hay notificaciones leídas que borrar.', 'ok'); return; }
        const ok = window.confirmModal
            ? await window.confirmModal({ title: 'Borrar leídas', message: 'Se borran para siempre tus ' + leidas + ' notificaciones ya leídas. Las no leídas se quedan.', confirmText: 'Borrar', danger: true })
            : false;
        if (!ok) return;
        try { await pedir('DELETE', panel.dataset.borrarleidas); } catch (e) {}
        cargar();
    });

    feed.addEventListener('click', async function (e) {
        const b = e.target.closest('[data-acc]'); if (!b) return;
        const card = b.closest('[data-id]'); const id = card.dataset.id;
        const it = datos.items.find(x => x.id === id); if (!it) return;

        if (b.dataset.acc === 'leer' || b.dataset.acc === 'noleida') {
            const leer = b.dataset.acc === 'leer';
            it.leida = leer;
            datos.sin_leer += leer ? -1 : 1;
            if (datos.por_tipo[it.tipo] !== undefined) datos.por_tipo[it.tipo] += leer ? -1 : 1;
            pintar();
            try { await pedir('POST', url(leer ? 'leer' : 'noleida', id)); } catch (e) { cargar(); }
        }
        if (b.dataset.acc === 'borrar') {
            card.style.transition = 'opacity .2s, transform .2s'; card.style.opacity = '0'; card.style.transform = 'translateX(30px)';
            datos.items = datos.items.filter(x => x.id !== id);
            if (!it.leida) { datos.sin_leer--; if (datos.por_tipo[it.tipo] !== undefined) datos.por_tipo[it.tipo]--; }
            datos.total--;
            conocidas?.delete(id);
            setTimeout(pintar, 200);
            try { await pedir('DELETE', url('borrar', id)); } catch (e) { cargar(); }
        }
    });

    document.addEventListener('visibilitychange', () => { if (!document.hidden) cargar(); });
    cargar();
    programar();

    // Por si otra parte del sistema quiere abrirlo.
    window.ObsNotificaciones = { abrir, cerrar, recargar: cargar };
})();
</script>
@endpush
@endonce
