@extends('layouts.dashboard')
@section('title', 'Recibir equipo')
@section('page-title', 'Recibir equipo')

@section('content')
    @include('structure.servicio_tecnico._estilos')
    @php
        use App\Models\OrdenServicio as OS;
        $clienteId = old('customer_id', $desde?->customer_id);
        $clienteNombre = old('cliente_nombre', $desde ? $desde->clienteTexto() : '');
        $llegada = old('llegada', $desde?->llegada ?? 'instalaciones');
    @endphp

    <x-ui.page-header title="Recibir equipo" :back="route('st.index')" />

    <form method="POST" action="{{ route('st.store') }}" enctype="multipart/form-data" id="rcForm" class="rc" novalidate>
        @csrf
        <input type="hidden" name="customer_id" id="rcCliente" value="{{ $clienteId }}">
        <input type="hidden" name="cliente_nombre" id="rcClienteNombre" value="{{ $clienteNombre }}">
        <input type="hidden" name="equipo_cliente_id" id="rcEquipoId" value="{{ old('equipo_cliente_id') }}">

        @if ($desde)
            <x-ui.alert style="margin:0 0 14px;">Otro equipo del mismo envío que <b>{{ $desde->folio }}</b>: ya están el cliente, el contacto y la guía.</x-ui.alert>
        @endif

        {{-- 1. Cliente --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>1. Cliente</h3></div>
            <div id="rcElegido" class="rc-elegido" @if (! $clienteId) hidden @endif>
                <div><b id="rcElegidoNombre">{{ $clienteNombre }}</b><span class="st-sub" id="rcElegidoDet"></span></div>
                <button type="button" class="btn btn--ghost" id="rcCambiar">Cambiar</button>
            </div>
            <div id="rcBuscarCaja" @if ($clienteId) hidden @endif>
                <input type="search" id="rcBuscar" placeholder="Busca por nombre o teléfono" autocomplete="off" style="width:100%;">
                <div class="rc-res" id="rcRes"></div>
                <p class="st-sub" style="margin:8px 0 0;">¿No está? <a href="{{ route('commercial.clientes.create') }}" target="_blank" rel="noopener">Regístralo</a> y vuelve a buscarlo.</p>
            </div>
            @error('customer_id')<div class="rc-err">{{ $message }}</div>@enderror

            <div id="rcContactoCaja" @if (! $clienteId) hidden @endif style="margin-top:16px;">
                <label class="st-etq" for="rcContacto">Contacto para avisos (opcional)</label>
                <p class="st-sub" style="margin:-2px 0 8px;">La persona que da seguimiento por el cliente, por ejemplo su asistente: a ella le llegan los avisos y el enlace para aprobar el presupuesto. Si es el mismo cliente, déjalo en «Sin contacto».</p>
                <select name="contacto_id" id="rcContacto" style="width:100%;" data-old="{{ old('contacto_id') ?: (old('contacto_nombre') ? 'nuevo' : $desde?->contacto_id) }}">
                    <option value="">Sin contacto (avisos al correo del cliente)</option>
                    <option value="nuevo">+ Nuevo contacto</option>
                </select>
                {{-- Contacto nuevo ya capturado: se ve en una línea y se puede editar. --}}
                <div class="rc-cto-res" id="rcContactoRes" hidden>
                    <span id="rcContactoResTxt"></span>
                    <button type="button" class="btn btn--ghost" id="rcContactoEditar" style="padding:5px 12px; font-size:13px;">Editar</button>
                </div>
                {{-- Va dentro del formulario para que sus campos se envíen con la recepción. --}}
                <dialog class="st-dialog" id="rcContactoDlg" aria-labelledby="rcContactoDlgT">
                    <div class="st-dialog-in">
                        <h3 id="rcContactoDlgT">Nuevo contacto</h3>
                        <p class="st-sub" style="margin:-6px 0 0;">A esta persona le llegan los avisos y el enlace para aprobar el presupuesto.</p>
                        <div class="rgrid-2">
                            <input type="text" name="contacto_nombre" placeholder="Nombre *" value="{{ old('contacto_nombre') }}" maxlength="160">
                            <input type="text" name="contacto_puesto" placeholder="Puesto (opcional)" value="{{ old('contacto_puesto') }}" maxlength="120">
                            <input type="text" name="contacto_telefono" placeholder="Teléfono" inputmode="tel" value="{{ old('contacto_telefono') }}" maxlength="20">
                            <input name="contacto_correo" type="email" placeholder="Correo" value="{{ old('contacto_correo') }}" maxlength="160">
                        </div>
                        <div class="st-dialog-acc">
                            <button type="button" class="btn btn--ghost" id="rcContactoCancelar">Cancelar</button>
                            <button type="button" class="btn" id="rcContactoOk">Usar este contacto</button>
                        </div>
                    </div>
                </dialog>
            </div>
        </x-ui.card>

        {{-- 2. Equipo --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>2. Equipo</h3></div>
            <div id="rcEquipos" class="rc-equipos"></div>
            <div id="rcEquipoNuevo" @if (old('equipo_cliente_id')) hidden @endif>
                <div class="rgrid-2">
                    <div>
                        <label class="st-etq" for="rcTipo">Tipo de equipo</label>
                        <select name="equipment_type_id" id="rcTipo" style="width:100%;">
                            <option value="">Otro (escríbelo)</option>
                            @foreach ($tipos as $t)
                                <option value="{{ $t->id }}" @selected((string) old('equipment_type_id') === (string) $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="tipo" id="rcTipoTexto" placeholder="Ej. Procesador de video" value="{{ old('tipo') }}" maxlength="120" style="width:100%; margin-top:6px;">
                        @error('tipo')<div class="rc-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="st-etq" for="rcMarcaSel">Marca y modelo</label>
                        {{-- Del catálogo según el tipo; «Otra» deja escribir marcas y modelos que no manejamos. --}}
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                            <div>
                                <select id="rcMarcaSel" style="width:100%;" hidden></select>
                                <input type="text" name="marca" id="rcMarca" placeholder="Marca" value="{{ old('marca') }}" maxlength="120" style="width:100%;">
                            </div>
                            <div>
                                <select id="rcModeloSel" style="width:100%;" hidden></select>
                                <input type="text" name="modelo" id="rcModelo" placeholder="Modelo" value="{{ old('modelo') }}" maxlength="120" style="width:100%;">
                            </div>
                        </div>
                        <div class="st-sub" id="rcModeloOtro" hidden style="margin-top:4px;">Escribe la marca o el modelo tal como viene en la placa.</div>
                    </div>
                    <div>
                        <label class="st-etq" for="rcSerie">Número de serie</label>
                        <input type="text" name="serie" id="rcSerie" placeholder="Como viene en la placa" value="{{ old('serie') }}" maxlength="120" style="width:100%; text-transform:uppercase;">
                        <label class="rc-check" style="margin-top:6px;"><input type="checkbox" name="sin_serie" value="1" id="rcSinSerie" @checked(old('sin_serie'))> No tiene serie visible</label>
                        @error('serie')<div class="rc-err">{{ $message }}</div>@enderror
                        <div id="rcSerieAviso" class="st-sub" hidden></div>
                    </div>
                    <div>
                        <label class="st-etq" for="rcInv">No. de inventario del cliente (si aplica)</label>
                        <input type="text" name="inventario_cliente" id="rcInv" value="{{ old('inventario_cliente') }}" maxlength="120" style="width:100%;">
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- 3. Recepción --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>3. Cómo llega</h3></div>
            <div class="et-opciones">
                <label class="et-opcion"><input type="radio" name="llegada" value="instalaciones" @checked($llegada === 'instalaciones')><span><b>En persona</b><small>Lo trajeron a nuestras instalaciones.</small></span></label>
                <label class="et-opcion"><input type="radio" name="llegada" value="paqueteria" @checked($llegada === 'paqueteria')><span><b>Por paquetería</b><small>Llegó con guía.</small></span></label>
            </div>
            <div class="rgrid-2" id="rcPaq" style="margin-top:12px;" @if ($llegada !== 'paqueteria') hidden @endif>
                <input type="text" name="paqueteria_entrada" placeholder="Paquetería (DHL, Estafeta…)" value="{{ old('paqueteria_entrada', $desde?->paqueteria_entrada) }}" maxlength="80">
                <div>
                    <input type="text" name="guia_entrada" placeholder="Número de guía" value="{{ old('guia_entrada', $desde?->guia_entrada) }}" maxlength="80" style="width:100%; text-transform:uppercase;">
                    @error('guia_entrada')<div class="rc-err">{{ $message }}</div>@enderror
                </div>
            </div>

            <label class="st-etq" for="rcFalla" style="margin-top:16px;">Falla que reporta el cliente</label>
            <textarea data-no-mayus name="falla_reportada" id="rcFalla" rows="3" maxlength="3000" style="width:100%;" placeholder="Con sus palabras: «no da imagen», «se apaga solo»…">{{ old('falla_reportada') }}</textarea>
            @error('falla_reportada')<div class="rc-err">{{ $message }}</div>@enderror

            <label class="st-etq" for="rcCond" style="margin-top:12px;">Condición física al llegar</label>
            <textarea data-no-mayus name="condicion_fisica" id="rcCond" rows="2" maxlength="3000" style="width:100%;" placeholder="Golpes, rayones, piezas flojas, sellos… o «Sin daños visibles».">{{ old('condicion_fisica') }}</textarea>
            @error('condicion_fisica')<div class="rc-err">{{ $message }}</div>@enderror

            <span class="st-etq" style="margin-top:12px; display:block;">Accesorios que llegan <small id="rcAccClase" style="font-weight:500; text-transform:none;"></small></span>
            {{-- Solo los que van con este tipo de equipo (endoscopio o equipo con cables). --}}
            <div class="rc-acc">
                @foreach (OS::ACCESORIOS as $clave => $texto)
                    @php($clases = collect(OS::ACCESORIOS_POR_CLASE)->filter(fn ($l) => in_array($clave, $l, true))->keys()->implode(' '))
                    @if ($clases !== '')
                        <label class="rc-check" data-acc-clase="{{ $clases }}"><input type="checkbox" name="accesorios[]" value="{{ $clave }}" @checked(in_array($clave, old('accesorios', []), true))> {{ $texto }}</label>
                    @endif
                @endforeach
            </div>
            <input type="text" name="accesorios_otros" placeholder="Otros accesorios (escríbelos)" value="{{ old('accesorios_otros') }}" maxlength="300" style="width:100%; margin-top:8px;">

            <label class="rc-check" style="margin-top:14px;"><input type="checkbox" name="acepta_cargo_diagnostico" value="1" id="rcCargo" @checked(old('acepta_cargo_diagnostico'))> El cliente aceptó un cargo de diagnóstico si no aprueba la reparación</label>
            <div id="rcCargoMonto" style="margin-top:8px; max-width:220px;" @if (! old('acepta_cargo_diagnostico')) hidden @endif>
                <input name="cargo_diagnostico" type="number" step="0.01" min="0" placeholder="Monto con IVA" value="{{ old('cargo_diagnostico') }}" style="width:100%;">
                @error('cargo_diagnostico')<div class="rc-err">{{ $message }}</div>@enderror
            </div>
        </x-ui.card>

        {{-- 4. Fotos --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>4. Fotos de cómo llega</h3><span class="st-sub" id="rcFotosN">0 fotos</span></div>
            <p class="st-sub" style="margin:0 0 10px;">Equipo completo, placa con la serie, daños y accesorios. El cliente las verá en su comprobante.</p>
            <input type="file" name="fotos[]" id="rcFotos" accept="image/*" multiple hidden>
            <input type="file" id="rcCamara" accept="image/*" capture="environment" hidden>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn--ghost" id="rcTomar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    Tomar foto
                </button>
                <button type="button" class="btn btn--ghost" id="rcElegirFotos">Elegir de la galería</button>
            </div>
            <div class="st-fotos" id="rcPrevias" style="margin-top:12px;"></div>
            @error('fotos')<div class="rc-err">{{ $message }}</div>@enderror
            @error('fotos.*')<div class="rc-err">{{ $message }}</div>@enderror
        </x-ui.card>

        <div class="rc-pie">
            <a href="{{ route('st.index') }}" class="btn btn--ghost">Cancelar</a>
            <button type="submit" class="btn" id="rcGuardar">Abrir orden y generar comprobante</button>
        </div>
    </form>

    <style>
        .rc { max-width:880px; margin:0 auto; }
        .rc-sec { margin-bottom:16px; }
        .rc-elegido { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border:1px solid var(--primary); border-radius:10px; background:var(--primary-soft); }
        .rc-res { display:grid; gap:4px; margin-top:6px; }
        .rc-res button { text-align:left; border:1px solid var(--border); background:var(--surface); border-radius:10px; padding:9px 12px; cursor:pointer; font:inherit; color:inherit; }
        .rc-res button:hover { border-color:var(--primary); }
        .rc-equipos { display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:8px; margin-bottom:12px; }
        .rc-equipos:empty { display:none; }
        .rc-eq { text-align:left; border:1px solid var(--border); background:var(--surface); border-radius:10px; padding:10px 12px; cursor:pointer; font:inherit; color:inherit; }
        .rc-eq.is-on { border-color:var(--primary); background:var(--primary-soft); }
        .rc-eq[disabled] { opacity:.55; cursor:not-allowed; }
        .rc-eq b { display:block; }
        .rc-check { display:flex; align-items:flex-start; gap:8px; font-size:13.5px; cursor:pointer; }
        .rc-acc { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:8px; }
        .rc-check[hidden], #rcEquipoNuevo select[hidden], #rcEquipoNuevo input[hidden] { display:none !important; }
        .rc-err { color:var(--danger); font-size:12.5px; margin-top:4px; }
        .rc-pie { display:flex; justify-content:flex-end; gap:8px; position:sticky; bottom:0; padding:12px 0; background:var(--bg, transparent); }
        .rc-quitar-foto { position:absolute; top:4px; right:4px; width:24px; height:24px; border-radius:50%; border:0; background:rgba(0,0,0,.55); color:#fff; cursor:pointer; line-height:24px; }
    </style>

    @push('scripts')
    <script>
    (function () {
        var R = { clientes: @json(route('st.clientes')), expediente: @json(route('st.expediente', ['cliente' => '__ID__'])) };
        var $ = function (id) { return document.getElementById(id); };
        var form = $('rcForm');
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

        /* ---------- Cliente ---------- */
        var t = null;
        $('rcBuscar').addEventListener('input', function () {
            clearTimeout(t);
            var q = this.value.trim();
            if (q.length < 2) { $('rcRes').innerHTML = ''; return; }
            t = setTimeout(function () {
                fetch(R.clientes + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        $('rcRes').innerHTML = d.clientes.length
                            ? d.clientes.map(function (c) { return '<button type="button" data-id="' + c.id + '" data-n="' + esc(c.nombre) + '" data-d="' + esc(c.detalle) + '"><b>' + esc(c.nombre) + '</b><span class="st-sub">' + esc(c.detalle) + '</span></button>'; }).join('')
                            : '<p class="st-sub" style="margin:6px 0;">No encontré clientes con eso.</p>';
                    });
            }, 250);
        });
        $('rcRes').addEventListener('click', function (e) {
            var b = e.target.closest('button[data-id]');
            if (b) elegirCliente(b.dataset.id, b.dataset.n, b.dataset.d);
        });
        $('rcCambiar').addEventListener('click', function () {
            $('rcCliente').value = ''; $('rcElegido').hidden = true; $('rcBuscarCaja').hidden = false;
            $('rcContactoCaja').hidden = true; $('rcEquipos').innerHTML = ''; elegirEquipo(null); $('rcBuscar').focus();
        });

        function elegirCliente(id, nombre, detalle) {
            $('rcCliente').value = id; $('rcClienteNombre').value = nombre;
            $('rcElegidoNombre').textContent = nombre; $('rcElegidoDet').textContent = detalle || '';
            $('rcElegido').hidden = false; $('rcBuscarCaja').hidden = true; $('rcContactoCaja').hidden = false;
            $('rcRes').innerHTML = ''; $('rcBuscar').value = '';
            cargarExpediente(id);
        }

        function cargarExpediente(id) {
            fetch(R.expediente.replace('__ID__', id), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var sel = $('rcContacto'), previo = sel.dataset.old || sel.value;
                    sel.querySelectorAll('option[data-c]').forEach(function (o) { o.remove(); });
                    d.contactos.forEach(function (c) {
                        var o = new Option(c.nombre + (c.puesto ? ' · ' + c.puesto : '') + (c.correo ? ' · ' + c.correo : ''), c.id);
                        o.dataset.c = '1'; sel.insertBefore(o, sel.options[1]);
                    });
                    if (previo) sel.value = previo;
                    sel.dataset.old = '';
                    sel.dispatchEvent(new Event('change'));

                    $('rcEquipos').innerHTML = d.equipos.map(function (e) {
                        var extra = [e.tipo, e.serie ? 'Serie ' + e.serie : 'Sin serie', e.servicios ? e.servicios + ' servicio(s)' : null].filter(Boolean).join(' · ');
                        var gar = e.garantia ? '<span class="badge ' + (e.garantia.vigente ? 'badge--ok' : 'badge--plain') + '" style="margin-top:4px;">Garantía ' + (e.garantia.vigente ? 'vigente' : 'vencida') + ' · ' + esc(e.garantia.vence || '') + '</span>' : '';
                        var abierta = e.abierta ? '<span class="badge badge--warn" style="margin-top:4px;">Ya está en el taller: ' + esc(e.abierta) + '</span>' : '';
                        return '<button type="button" class="rc-eq" data-eq="' + e.id + '" data-clase-txt="' + esc((e.tipo || '') + ' ' + (e.nombre || '')) + '"' + (e.abierta ? ' disabled' : '') + '><b>' + esc(e.nombre) + '</b><span class="st-sub">' + esc(extra) + '</span>' + gar + abierta + '</button>';
                    }).join('') + (d.equipos.length ? '<button type="button" class="rc-eq" data-eq=""><b>+ Otro equipo</b><span class="st-sub">Que no esté en su expediente</span></button>' : '');
                    elegirEquipo($('rcEquipoId').value || (d.equipos.length ? '' : null));
                });
        }

        /* ---------- Contacto: "Sin contacto" no pide nada; "+ Nuevo" abre el modal ---------- */
        var ctoSel = $('rcContacto'), ctoDlg = $('rcContactoDlg'), ctoPrevio = '';
        var ctoCampo = function (n) { return form.querySelector('[name="contacto_' + n + '"]'); };
        var ctoOpcionNueva = ctoSel.querySelector('option[value="nuevo"]');
        function ctoPintar() {
            var nombre = ctoCampo('nombre').value.trim();
            var listo = ctoSel.value === 'nuevo' && nombre;
            $('rcContactoRes').hidden = !listo;
            $('rcContactoResTxt').textContent = listo ? [nombre, ctoCampo('puesto').value.trim(), ctoCampo('telefono').value.trim(), ctoCampo('correo').value.trim()].filter(Boolean).join(' · ') : '';
            ctoOpcionNueva.textContent = listo ? 'Nuevo contacto: ' + nombre : '+ Nuevo contacto';
        }
        function ctoLimpiar() { ['nombre', 'puesto', 'telefono', 'correo'].forEach(function (n) { ctoCampo(n).value = ''; }); }
        function ctoAbrir() { ctoDlg.showModal(); setTimeout(function () { ctoCampo('nombre').focus(); }, 30); }
        ctoSel.addEventListener('focus', function () { if (this.value !== 'nuevo') ctoPrevio = this.value; });
        ctoSel.addEventListener('change', function () {
            if (this.value === 'nuevo') {
                // Al volver de un error de validación ya trae los datos: no se abre solo.
                if (!ctoCampo('nombre').value.trim()) ctoAbrir();
            } else {
                // Otro contacto o "Sin contacto": nada de crear uno nuevo.
                ctoLimpiar();
                ctoPrevio = this.value;
            }
            ctoPintar();
        });
        $('rcContactoEditar').addEventListener('click', ctoAbrir);
        $('rcContactoOk').addEventListener('click', function () {
            if (!ctoCampo('nombre').value.trim()) { ctoCampo('nombre').focus(); showToast('Escribe el nombre del contacto.', 'warn'); return; }
            var correo = ctoCampo('correo');
            if (correo.value.trim() && !correo.checkValidity()) { correo.focus(); showToast('Revisa el correo del contacto.', 'warn'); return; }
            if (!ctoCampo('telefono').value.trim() && !correo.value.trim()) { ctoCampo('telefono').focus(); showToast('Pon al menos un teléfono o un correo para avisarle.', 'warn'); return; }
            ctoDlg.close(); ctoPintar();
        });
        function ctoCancelar() {
            if (ctoSel.value === 'nuevo' && !ctoCampo('nombre').value.trim()) { ctoLimpiar(); ctoSel.value = ctoPrevio; }
            if (ctoDlg.open) ctoDlg.close();
            ctoPintar();
        }
        $('rcContactoCancelar').addEventListener('click', ctoCancelar);
        ctoDlg.addEventListener('cancel', function (e) { e.preventDefault(); ctoCancelar(); });
        // Enter dentro del modal no envía toda la recepción.
        ctoDlg.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('rcContactoOk').click(); } });

        /* ---------- Equipo ---------- */
        $('rcEquipos').addEventListener('click', function (e) {
            var b = e.target.closest('[data-eq]');
            if (b && !b.disabled) elegirEquipo(b.dataset.eq);
        });
        function elegirEquipo(id) {
            $('rcEquipoId').value = id || '';
            document.querySelectorAll('.rc-eq').forEach(function (b) { b.classList.toggle('is-on', id !== null && b.dataset.eq === String(id || '')); });
            $('rcEquipoNuevo').hidden = !!id;
            var b = id ? document.querySelector('.rc-eq[data-eq="' + id + '"]') : null;
            claseEquipoElegido = b ? claseDe(b.dataset.claseTxt) : null;
            if (typeof clasificar === 'function') clasificar();
        }
        function tipoTexto() { $('rcTipoTexto').hidden = !!$('rcTipo').value; }
        $('rcTipo').addEventListener('change', function () { tipoTexto(); pintarMarcas(); clasificar(); });
        $('rcTipoTexto').addEventListener('input', clasificar);
        tipoTexto();

        /* ---------- Marca y modelo del catálogo ---------- */
        var CATALOGO = @json($catalogo);
        var OTRA = '__otra__';
        function opciones(sel, lista, vacio, otra) {
            sel.innerHTML = '';
            sel.appendChild(new Option(vacio, ''));
            lista.forEach(function (t) { sel.appendChild(new Option(t, t)); });
            sel.appendChild(new Option(otra, OTRA));
        }
        function marcasDelTipo() { return CATALOGO[$('rcTipo').value] || []; }
        function pintarMarcas() {
            var marcas = marcasDelTipo(), sel = $('rcMarcaSel'), actual = $('rcMarca').value.trim();
            if (!marcas.length) { sel.hidden = true; $('rcMarca').hidden = false; pintarModelos(); return; }
            opciones(sel, marcas.map(function (m) { return m.marca; }), 'Elige la marca', 'Otra marca…');
            var hay = marcas.some(function (m) { return m.marca.toUpperCase() === actual.toUpperCase(); });
            sel.value = actual === '' ? '' : (hay ? marcas.find(function (m) { return m.marca.toUpperCase() === actual.toUpperCase(); }).marca : OTRA);
            sel.hidden = false;
            $('rcMarca').hidden = sel.value !== OTRA;
            pintarModelos();
        }
        function modelosDeMarca() {
            var m = marcasDelTipo().find(function (x) { return x.marca === $('rcMarcaSel').value; });
            return m ? m.modelos : [];
        }
        function pintarModelos() {
            var sel = $('rcModeloSel'), modelos = $('rcMarcaSel').hidden ? [] : modelosDeMarca(), actual = $('rcModelo').value.trim();
            if (!modelos.length) {
                sel.hidden = true; $('rcModelo').hidden = false;
            } else {
                opciones(sel, modelos.map(function (m) { return m.n; }), 'Elige el modelo', 'Otro modelo…');
                var hay = modelos.find(function (m) { return m.n.toUpperCase() === actual.toUpperCase(); });
                sel.value = actual === '' ? '' : (hay ? hay.n : OTRA);
                sel.hidden = false;
                $('rcModelo').hidden = sel.value !== OTRA;
            }
            $('rcModeloOtro').hidden = $('rcMarca').hidden && $('rcModelo').hidden;
            clasificar();
        }
        $('rcMarcaSel').addEventListener('change', function () {
            var otra = this.value === OTRA;
            $('rcMarca').value = otra ? '' : this.value;
            $('rcMarca').hidden = !otra;
            $('rcModelo').value = '';
            pintarModelos();
            if (otra) $('rcMarca').focus();
        });
        $('rcModeloSel').addEventListener('change', function () {
            var otro = this.value === OTRA;
            $('rcModelo').value = otro ? '' : this.value;
            $('rcModelo').hidden = !otro;
            $('rcModeloOtro').hidden = $('rcMarca').hidden && $('rcModelo').hidden;
            clasificar();
            if (otro) $('rcModelo').focus();
        });

        /* ---------- Accesorios según el equipo ---------- */
        var claseEquipoElegido = null;
        function claseDe(texto) {
            texto = (texto || '').toUpperCase();
            if (/PROCESADOR|FUENTE|TORRE|MONITOR|INSUFLADOR|BOMBA|LAVADORA|GRABADOR|C[AÁ]MARA|CONSOLA|GENERADOR|IMPRESORA|ULTRASONIDO|ELECTROCIRUG/.test(texto)) return 'equipo';
            if (/SCOP|ENDOSCOP|BRONCO|NASOFARING|DUODENO|GASTRO|COLONO|URETERO|CISTO/.test(texto)) return 'endoscopio';
            return texto ? 'equipo' : null;
        }
        function clasificar() {
            var clase = claseEquipoElegido;
            if (!$('rcEquipoId').value) {
                var modelo = modelosDeMarca().find(function (m) { return m.n === $('rcModeloSel').value; });
                var tipo = $('rcTipo').value ? $('rcTipo').selectedOptions[0].textContent : $('rcTipoTexto').value;
                clase = (modelo && modelo.s ? claseDe(modelo.s) : null) || claseDe(tipo);
            }
            document.querySelectorAll('[data-acc-clase]').forEach(function (l) {
                var ver = !clase || l.dataset.accClase.split(' ').indexOf(clase) !== -1;
                l.hidden = !ver;
                if (!ver) l.querySelector('input').checked = false;
            });
            $('rcAccClase').textContent = clase === 'endoscopio' ? '· de endoscopio' : (clase === 'equipo' ? '· de equipo' : '');
        }
        pintarMarcas();
        $('rcSinSerie').addEventListener('change', function () { $('rcSerie').disabled = this.checked; if (this.checked) $('rcSerie').value = ''; });
        if ($('rcSinSerie').checked) $('rcSerie').disabled = true;

        /* ---------- Llegada y cargo ---------- */
        form.querySelectorAll('[name=llegada]').forEach(function (r) {
            r.addEventListener('change', function () { $('rcPaq').hidden = form.llegada.value !== 'paqueteria'; });
        });
        $('rcCargo').addEventListener('change', function () { $('rcCargoMonto').hidden = !this.checked; });

        /* ---------- Fotos: se reducen en el celular antes de subir ---------- */
        var fotos = [];
        $('rcTomar').addEventListener('click', function () { $('rcCamara').click(); });
        $('rcElegirFotos').addEventListener('click', function () { $('rcFotos').click(); });
        [$('rcCamara'), $('rcFotos')].forEach(function (inp) {
            inp.addEventListener('change', function () {
                var lista = Array.prototype.slice.call(inp.files || []);
                inp.value = '';
                lista.forEach(function (f) { reducir(f).then(function (r) { fotos.push(r); pintarFotos(); }); });
            });
        });
        function reducir(file) {
            return new Promise(function (ok) {
                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { ok(file); return; }
                var img = new Image(), url = URL.createObjectURL(file);
                img.onload = function () {
                    var max = 1600, e = Math.min(1, max / Math.max(img.width, img.height));
                    var c = document.createElement('canvas'); c.width = Math.round(img.width * e); c.height = Math.round(img.height * e);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    URL.revokeObjectURL(url);
                    c.toBlob(function (b) { ok(b ? new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
                };
                img.onerror = function () { URL.revokeObjectURL(url); ok(file); };
                img.src = url;
            });
        }
        function pintarFotos() {
            $('rcFotosN').textContent = fotos.length + (fotos.length === 1 ? ' foto' : ' fotos');
            $('rcPrevias').innerHTML = fotos.map(function (f, i) {
                var src = /^image\/(jpeg|png|webp)$/.test(f.type) ? URL.createObjectURL(f) : '';
                return '<div class="st-foto">' + (src ? '<img src="' + src + '" alt="">' : '<div class="st-foto-doc">' + esc(f.name) + '</div>')
                    + '<button type="button" class="rc-quitar-foto" data-quitar="' + i + '" aria-label="Quitar foto">×</button></div>';
            }).join('');
        }
        $('rcPrevias').addEventListener('click', function (e) {
            var b = e.target.closest('[data-quitar]');
            if (b) { fotos.splice(+b.dataset.quitar, 1); pintarFotos(); }
        });

        /* ---------- Revisar y enviar ---------- */
        form.addEventListener('submit', function (e) {
            var falta = [];
            if (!$('rcCliente').value) falta.push('el cliente');
            if (!$('rcEquipoId').value) {
                if (!$('rcTipo').value && !$('rcTipoTexto').value.trim()) falta.push('el tipo de equipo');
                if (!$('rcSerie').value.trim() && !$('rcSinSerie').checked) falta.push('el número de serie');
            }
            if (form.llegada.value === 'paqueteria' && !form.guia_entrada.value.trim()) falta.push('la guía');
            if (!$('rcFalla').value.trim()) falta.push('la falla reportada');
            if (!$('rcCond').value.trim()) falta.push('la condición física');
            if (!fotos.length) falta.push('al menos una foto');
            if (falta.length) { e.preventDefault(); showToast('Falta ' + falta.join(', ') + '.', 'warn'); return; }

            var dt = new DataTransfer();
            fotos.forEach(function (f) { dt.items.add(f); });
            $('rcFotos').files = dt.files;
            if ($('rcContacto').value === 'nuevo') $('rcContacto').value = '';
            $('rcGuardar').disabled = true; $('rcGuardar').textContent = 'Guardando…';
        });

        if ($('rcCliente').value) cargarExpediente($('rcCliente').value);
    })();
    </script>
    @endpush
@endsection
