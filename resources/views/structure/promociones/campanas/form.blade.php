@extends('structure.commercial_management.erp')

@php
    $editando = $campana->exists;
    $f = old('filtros', $campana->filtros ?? ['modo' => 'segmento', 'segmento' => 'todos']);
    $segUi = ($f['modo'] ?? 'segmento') === 'manual' ? 'manual' : ($f['segmento'] ?? 'todos');
    $itemsJs = old('items') ? collect(old('items'))->map(fn ($k) => ['clave' => $k, 'nombre' => $k, 'precio' => 0])->values() : $itemsIniciales->values();
@endphp

@section('title', $editando ? 'Editar campaña' : 'Nueva campaña')
@section('page-title', 'Marketing y promociones')

@section('erp_content')
<div class="mk" data-no-mayus>
    @include('structure.promociones._shell', ['tab' => 'campanas'])

    <form id="campForm" method="POST" enctype="multipart/form-data" novalidate
          action="{{ $editando ? route('promociones.campanas.update', $campana) : route('promociones.campanas.store') }}">
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="mk-card" style="overflow:visible;">
            <div class="mk-dh" style="border-bottom:0; padding-bottom:6px;">
                <a href="{{ $editando ? route('promociones.campanas.show', $campana) : route('promociones.campanas.index') }}" class="mk-ico" aria-label="Volver" data-salir>@include('structure.promociones._ic', ['n' => 'chevron', 'c' => 'rot'])</a>
                <h2>{{ $editando ? 'Editar campaña' : 'Nueva campaña' }}</h2>
                @if ($editando)<span class="mk-badge {{ $campana->tonoEstado() }}">{{ $campana->estadoLabel() }}</span>@endif
            </div>
            <div class="mk-steps" aria-label="Pasos">
                <button type="button" class="mk-step" data-ir="1"><span class="b">1</span>Contenido</button>
                <button type="button" class="mk-step" data-ir="2"><span class="b">2</span>Destinatarios</button>
                <button type="button" class="mk-step" data-ir="3"><span class="b">3</span>Programación</button>
                <button type="button" class="mk-step" data-ir="4"><span class="b">4</span>Revisión</button>
            </div>

            <div class="mk-wz" style="grid-template-columns:minmax(0,1fr) 340px;">
                <div class="mk-wz-main" style="max-height:none;">
                    @if ($errors->any())
                        <div class="mk-badge danger" style="height:auto; padding:8px 12px; border-radius:8px; margin-bottom:12px; display:block; font-weight:500;">
                            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                        </div>
                    @endif

                    {{-- ===== 1. Contenido ===== --}}
                    <section class="mk-panel" data-paso="1">
                        <div class="mk-r2">
                            <div class="mk-f"><label for="nombre">Nombre interno</label><input id="nombre" name="nombre" class="mk-in" maxlength="255" required value="{{ old('nombre', $campana->nombre) }}" placeholder="Buen Fin · ginecología"><span class="mk-err" data-err="nombre">{{ $errors->first('nombre') }}</span></div>
                            <div class="mk-f"><label for="titulo_oferta">Título en la oferta</label><input id="titulo_oferta" name="titulo_oferta" class="mk-in" maxlength="120" value="{{ old('titulo_oferta', $campana->titulo_oferta) }}" placeholder="10 % en monitores"></div>
                        </div>
                        <div class="mk-f">
                            <label for="mensaje">Texto de la oferta <span class="mk-muted" style="font-weight:400;" data-tip-mk="Variable 2 de la plantilla">· @include('structure.promociones._ic', ['n' => 'chat'])</span></label>
                            <textarea id="mensaje" name="mensaje" class="mk-in" maxlength="600" required placeholder="Tu monitor de signos vitales con 10 % de descuento y envío sin costo.">{{ old('mensaje', $campana->mensaje) }}</textarea>
                            <div style="display:flex; justify-content:space-between;"><span class="mk-err" data-err="mensaje">{{ $errors->first('mensaje') }}</span><span class="mk-hint mk-num"><span id="msgCuenta">0</span>/600</span></div>
                        </div>
                        <div class="mk-r2">
                            <div class="mk-f"><label for="imagen">Imagen <span class="mk-muted" style="font-weight:400;">JPG/PNG · 5 MB</span></label>
                                <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png" class="mk-in" style="padding-top:6px;">
                                @if ($campana->imagen_path)<label class="mk-switch" style="border:0;"><span>Quitar la imagen actual</span><input type="checkbox" name="quitar_imagen" value="1" id="quitarImg"></label>@endif
                                <span class="mk-err">{{ $errors->first('imagen') }}</span></div>
                            <div class="mk-f"><label for="cupon_id">Cupón</label>
                                <select id="cupon_id" name="cupon_id" class="mk-in">
                                    <option value="">Sin cupón</option>
                                    @foreach ($cupones as $c)
                                        <option value="{{ $c->id }}" data-codigo="{{ $c->codigo }}" data-molde="{{ $c->esPlantilla() ? 1 : 0 }}" data-desc="{{ $c->textoDescuento() }}"
                                                data-vence="{{ $c->vence_en?->format('d/m/Y') }}" @selected((string) old('cupon_id', $campana->cupon_id) === (string) $c->id)>
                                            {{ $c->codigo }} · {{ $c->textoDescuento() }}{{ $c->esPlantilla() ? ' · código por cliente' : '' }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="cupon_exclusivo" id="cupon_exclusivo" value="{{ old('cupon_exclusivo', $campana->cupon_exclusivo) ? 1 : 0 }}">
                                <span class="mk-hint" id="cuponNota"></span><span class="mk-err">{{ $errors->first('cupon_id') }}</span></div>
                        </div>
                        <p class="mk-h4">Productos de la oferta</p>
                        <div class="mk-ac"><input id="prodBuscar" class="mk-in" placeholder="Buscar producto o paquete" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="prodLista"><div id="prodLista" class="mk-ac-list" role="listbox"></div></div>
                        <div id="prodElegidos" style="margin-top:8px;"></div>
                        <span class="mk-err" data-err="items">{{ $errors->first('items') }}</span>
                        <details style="margin-top:12px;"><summary class="mk-lbl" style="cursor:pointer;">Avanzado</summary>
                            <div class="mk-f" style="margin-top:8px;"><label for="plantilla">Plantilla de WhatsApp</label>
                                <select id="plantilla" name="plantilla" class="mk-in">
                                    @foreach ($plantillas as $p)
                                        <option value="{{ $p['nombre'] }}" @selected(old('plantilla', $plantillaElegida) === $p['nombre'])>{{ $p['nombre'] }}{{ $p['imagen'] ? ' · con imagen' : '' }}</option>
                                    @endforeach
                                </select>
                                <span class="mk-muted" style="font-size:11.5px;">{{ collect($plantillas)->first()['verificada'] ?? false ? 'Solo aparecen las aprobadas en Meta que sirven para campañas.' : 'Sin conexión con Meta: se usa la plantilla configurada.' }}</span>
                                <span class="mk-err" data-err="plantilla">{{ $errors->first('plantilla') }}</span>
                            </div>
                        </details>
                    </section>

                    {{-- ===== 2. Destinatarios ===== --}}
                    <section class="mk-panel" data-paso="2" hidden>
                        <div class="mk-opts" id="segs" role="radiogroup" aria-label="Segmento">
                            @foreach (['todos' => ['usuarios', 'Todos', 'todos los clientes'], 'nuevos' => ['plus', 'Nuevos', 'alta reciente'], 'frecuentes' => ['ventas', 'Frecuentes', 'compran seguido'],
                                       'inactivos' => ['reloj', 'Inactivos', 'sin comprar'], 'productos' => ['tag', 'Por producto', 'compraron algo'], 'monto' => ['porcentaje', 'Por monto', 'compras acumuladas'],
                                       'manual' => ['check', 'Elegir clientes', 'tú decides a quién']] as $k => [$icono, $t, $s])
                                <label class="mk-opt"><input type="radio" name="seg_ui" value="{{ $k }}" @checked($segUi === $k)>
                                    <b>@include('structure.promociones._ic', ['n' => $icono]){{ $t }}</b><span class="cnt mk-num" data-cnt="{{ $k }}">{{ in_array($k, ['todos', 'nuevos', 'frecuentes', 'inactivos']) ? '…' : '' }}</span><span>{{ $s }}</span></label>
                            @endforeach
                        </div>
                        <input type="hidden" name="filtros[modo]" id="f_modo">
                        <input type="hidden" name="filtros[segmento]" id="f_segmento">
                        <div style="margin-top:14px;">
                            <div class="mk-r2" data-seg="nuevos inactivos"><div class="mk-f"><label for="dias">Días</label><input id="dias" type="number" min="1" name="filtros[dias]" class="mk-in" value="{{ $f['dias'] ?? '' }}" placeholder="30 / 180"></div></div>
                            <div class="mk-r2" data-seg="frecuentes"><div class="mk-f"><label for="min_compras">Compras mínimas</label><input id="min_compras" type="number" min="1" name="filtros[min_compras]" class="mk-in" value="{{ $f['min_compras'] ?? '' }}" placeholder="3"></div></div>
                            <div class="mk-r2" data-seg="monto">
                                <div class="mk-f"><label for="monto_min">Desde</label><div class="mk-affix pre"><span>$</span><input id="monto_min" type="number" min="0" step="0.01" name="filtros[monto_min]" class="mk-in" value="{{ $f['monto_min'] ?? '' }}" placeholder="0"></div></div>
                                <div class="mk-f"><label for="monto_max">Hasta</label><div class="mk-affix pre"><span>$</span><input id="monto_max" type="number" min="0" step="0.01" name="filtros[monto_max]" class="mk-in" value="{{ $f['monto_max'] ?? '' }}" placeholder="Sin tope"></div></div>
                            </div>
                            <div data-seg="productos"><div class="mk-ac"><input id="segProdBuscar" class="mk-in" placeholder="Productos que compró" autocomplete="off"><div id="segProdLista" class="mk-ac-list"></div></div><div id="segProdChips" class="mk-tags"></div></div>
                            <div class="mk-catbox">
                                <p class="mk-h4" style="margin:0 0 8px;">Categorías <span class="mk-muted" style="font-weight:400;">(puedes elegir varias)</span></p>
                                <div id="segCatChips" class="mk-cat-chips"></div>
                                <p class="mk-hint" id="segCatHint" style="margin:8px 0 0;"></p>
                                <div id="segCatClientes" class="mk-cat-clientes" hidden>
                                    <p class="mk-h4" style="margin:12px 0 6px;">Clientes de la categoría seleccionada</p>
                                    <div id="segCatClientesLista" class="mk-cat-clientes-lista"></div>
                                </div>
                            </div>
                            <div data-seg="manual" class="mk-clsel">
                                <div class="mk-clsel-bar">
                                    <input id="cliFiltro" class="mk-in" placeholder="Buscar por nombre o teléfono" autocomplete="off">
                                    <button type="button" class="mk-btn sec" id="cliTodos">Seleccionar todos</button>
                                    <button type="button" class="mk-btn ghost" id="cliNinguno">Quitar todos</button>
                                </div>
                                <div class="mk-hint" id="cliCuenta"></div>
                                <div class="mk-clsel-lista" id="cliTabla"></div>
                            </div>
                        </div>
                        <span class="mk-err" data-err="filtros">{{ $errors->first('filtros.clientes') }}</span>
                    </section>

                    {{-- ===== 3. Programación ===== --}}
                    <section class="mk-panel" data-paso="3" hidden>
                        <p class="mk-h4">Vigencia de la oferta</p>
                        <div class="mk-r2">
                            <div class="mk-f"><label for="vigencia_inicio">Abre</label><input id="vigencia_inicio" name="vigencia_inicio" type="datetime-local" class="mk-in" value="{{ old('vigencia_inicio', $campana->vigencia_inicio?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="mk-f"><label for="vigencia_fin">Cierra</label><input id="vigencia_fin" name="vigencia_fin" type="datetime-local" class="mk-in" value="{{ old('vigencia_fin', $campana->vigencia_fin?->format('Y-m-d\TH:i')) }}"><span class="mk-err" data-err="vigencia_fin">{{ $errors->first('vigencia_fin') }}</span></div>
                        </div>
                        <p class="mk-h4" style="margin-top:6px;">Envío</p>
                        <div class="mk-opts" role="radiogroup" aria-label="Cuándo enviar">
                            <label class="mk-opt"><input type="radio" name="cuando_ui" value="despues" @checked(! $campana->programada_para)><b>@include('structure.promociones._ic', ['n' => 'reloj'])Después</b><span>Guardar borrador y mandar una prueba primero</span></label>
                            <label class="mk-opt"><input type="radio" name="cuando_ui" value="programar" @checked((bool) $campana->programada_para)><b>@include('structure.promociones._ic', ['n' => 'calendario'])Programar</b><span>Sale sola a la hora indicada</span></label>
                        </div>
                        <div class="mk-f" id="progBox" style="margin-top:12px;"><label for="programar_para">Fecha y hora de envío</label>
                            <input id="programar_para" type="datetime-local" class="mk-in" min="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}" value="{{ old('programar_para', $campana->programada_para?->format('Y-m-d\TH:i')) }}">
                            <span class="mk-err" data-err="programar_para">{{ $errors->first('programar_para') }}</span></div>
                        <input type="hidden" name="programar_para" id="programar_para_h">
                        @if ($editando && $campana->estado === 'programada')<input type="hidden" name="quitar_programacion" id="quitarProg" value="0">@endif
                    </section>

                    {{-- ===== 4. Revisión ===== --}}
                    <section class="mk-panel" data-paso="4" hidden>
                        <div class="mk-chk mk-chk-final"><div class="mk-chk-t" id="chkTitulo4"></div><ul class="mk-chk-l" id="chkLista4"></ul></div>
                        <ul class="mk-rows" id="rev"></ul>
                        <p class="mk-hint" style="margin-top:12px;">@include('structure.promociones._ic', ['n' => 'alerta']) Al guardar no se envía nada: desde el detalle mandas una prueba a un número autorizado.</p>
                    </section>
                </div>

                <aside class="mk-wz-side">
                    <details open><summary>Vista previa</summary><div>
                        <div class="mk-wa"><span class="mk-badge neutral etq">Vista previa</span>
                            <div class="mk-wa-b borrador" style="margin-top:18px;">
                                <img id="pvImg" src="{{ $campana->imagenUrl() ?? asset('images/logo.png') }}" alt="">
                                <div class="mk-wa-t" id="pvTxt"></div>
                                <div class="mk-wa-h">sin enviar</div>
                                <div class="mk-wa-btn">@include('structure.promociones._ic', ['n' => 'enviar'])<span id="pvBoton"></span></div>
                                <div class="mk-wa-btn" id="pvBaja">No recibir promociones</div>
                            </div>
                        </div>
                        <div class="mk-card" style="margin-top:12px; box-shadow:none;">
                            <div class="mk-card-b">
                                <span class="mk-lbl">@include('structure.promociones._ic', ['n' => 'usuarios']) Recibirían hoy</span>
                                <div style="font-size:26px; font-weight:750; letter-spacing:-.02em;" class="mk-num" id="audN">—</div>
                                <div class="mk-hint" id="audExcl"></div>
                            </div>
                        </div>
                        <div class="mk-card mk-chk" style="margin-top:12px; box-shadow:none;">
                            <div class="mk-card-b">
                                <span class="mk-lbl">¿Está todo bien?</span>
                                <div class="mk-chk-t" id="chkTitulo"></div>
                                <ul class="mk-chk-l" id="chkLista"></ul>
                            </div>
                        </div>
                    </div></details>
                </aside>
            </div>

            <div class="mk-df" style="justify-content:space-between;">
                <button type="button" class="mk-btn ghost" id="atras">Atrás</button>
                <div style="display:flex; gap:8px;">
                    <a class="mk-btn sec" data-salir href="{{ $editando ? route('promociones.campanas.show', $campana) : route('promociones.campanas.index') }}">Cancelar</a>
                    <button type="button" class="mk-btn" id="sig">Siguiente</button>
                </div>
            </div>
        </div>
        <div id="ocultos"></div>
    </form>
</div>
<style>
    .mk .rot { transform: rotate(90deg); }
    /* Elegir clientes */
    .mk-clsel-bar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
    .mk-clsel-bar .mk-in { flex:1 1 220px; }
    .mk-clsel #cliCuenta { margin:8px 0 6px; }
    .mk-clsel-lista { max-height:340px; overflow-y:auto; border:1px solid var(--border); border-radius:10px; }
    .mk-clsel-fila { display:flex; align-items:center; gap:10px; padding:9px 12px; border-bottom:1px solid var(--border); cursor:pointer; }
    .mk-clsel-fila:last-child { border-bottom:0; }
    .mk-clsel-fila:hover { background:var(--surface-2); }
    .mk-clsel-fila input { width:17px; height:17px; accent-color:var(--primary); flex:none; }
    .mk-clsel-fila .n { flex:1; min-width:0; }
    .mk-clsel-fila .n b, .mk-clsel-fila .n small { display:block; }
    .mk-clsel-fila .n small { color:var(--muted); font-size:12px; }
    .mk-clsel-fila.no { cursor:not-allowed; opacity:.65; }
    .mk-clsel-vacio { padding:16px; color:var(--muted); font-size:13px; text-align:center; }
    .mk-cat-chips { display:flex; flex-wrap:wrap; gap:8px; }
    .mk-cat-chip { border:1px solid var(--border); border-radius:999px; background:var(--surface-2); color:var(--text); padding:8px 12px; font:inherit; font-size:12px; cursor:pointer; }
    .mk-cat-chip:hover { border-color:var(--primary); }
    .mk-cat-chip.on { border-color:var(--primary); background:var(--primary); color:#fff; }
    .mk-cat-clientes { margin-top:4px; padding-top:10px; border-top:1px solid var(--border); }
    .mk-cat-clientes-lista { display:flex; flex-wrap:wrap; gap:6px 14px; }
    .mk-cat-cliente { display:inline-flex; align-items:center; gap:6px; color:var(--text); font-size:12px; }
    .mk-cat-cliente::before { content:'•'; color:var(--primary); font-size:16px; line-height:1; }
    /* ¿Está todo bien? */
    .mk-chk-t { margin:4px 0 8px; font-weight:700; font-size:14px; }
    .mk-chk-t.ok { color:var(--green); } .mk-chk-t.warn { color:var(--accent); } .mk-chk-t.error { color:var(--danger); }
    .mk-chk-l { list-style:none; margin:0; padding:0; display:grid; gap:6px; }
    .mk-chk-l li { display:flex; gap:8px; align-items:flex-start; font-size:12.5px; line-height:1.4; color:var(--text); cursor:pointer; }
    .mk-chk-l li .i { flex:0 0 18px; height:18px; border-radius:50%; display:grid; place-items:center; font-size:11px; font-weight:800; color:#fff; }
    .mk-chk-ok .i { background:var(--green); } .mk-chk-warn .i { background:var(--accent); } .mk-chk-error .i { background:var(--danger); }
    .mk-chk-error span:last-child { color:var(--danger); font-weight:600; }
    .mk-chk-final { margin:0 0 14px; padding:12px 14px; border:1px solid var(--border); border-radius:10px; }
</style>

<script>
(function () {
    const { api, debounce, ic, esc, money, toast, confirmar } = window.MK;
    const $ = id => document.getElementById(id);
    const R = { productos: @json(route('commercial.cotizaciones.productos.buscar')), clientes: @json(route('commercial.cotizaciones.clientes.buscar')),
                audiencia: @json(route('promociones.campanas.audiencia')), clientesLista: @json(route('promociones.campanas.clientes-lista')), segmentos: @json(route('promociones.datos.campanas.segmentos')) };
    // Plantillas aprobadas: la vista previa usa el texto, la imagen y los botones de la elegida.
    const PLANTILLAS = @json($plantillas);
    let PLANTILLA = '';
    function usarPlantilla() {
        const p = PLANTILLAS[$('plantilla').value] || Object.values(PLANTILLAS)[0] || { texto: '', imagen: true, boton: 'Ver oferta', baja: true };
        PLANTILLA = p.texto;
        if ($('pvImg')) $('pvImg').hidden = !p.imagen;
        $('pvBoton').textContent = p.boton;
        $('pvBaja').hidden = !p.baja;
    }
    const st = {
        paso: 1, sucio: false, enviando: false,
        items: @json($itemsJs),
        segProductos: @json($productosSegmento->map(fn ($p) => ['clave' => $p['clave'], 'nombre' => $p['nombre']])->values()),
        segCategorias: @json(collect($f['categorias'] ?? [])->map('intval')->values()),
        clientes: @json($clientesIniciales->map(fn ($c) => ['id' => $c->id, 'nombre' => trim($c->nombre.' '.$c->apellido)])->values()),
        aud: null,
    };
    const seg = () => document.querySelector('[name="seg_ui"]:checked')?.value || 'todos';
    const cuando = () => document.querySelector('[name="cuando_ui"]:checked')?.value || 'despues';

    function buscador(input, lista, ruta, fila, elegir) {
        let res = [], act = -1;
        input.addEventListener('input', debounce(async () => {
            const q = input.value.trim();
            if (q.length < 2) { lista.classList.remove('on'); return; }
            try { res = await api(ruta + '?q=' + encodeURIComponent(q)); } catch (e) { res = []; }
            act = -1;
            lista.innerHTML = res.length ? res.map((d, i) => `<div class="mk-ac-item" data-i="${i}">${fila(d)}</div>`).join('') : '<div class="mk-ac-item"><small>Sin resultados</small></div>';
            lista.classList.add('on'); input.setAttribute('aria-expanded', 'true');
        }, 250));
        const tomar = i => { if (res[i]) { elegir(res[i]); input.value = ''; lista.classList.remove('on'); st.sucio = true; } };
        lista.addEventListener('mousedown', e => { const it = e.target.closest('[data-i]'); if (it) { e.preventDefault(); tomar(+it.dataset.i); } });
        input.addEventListener('keydown', e => {
            if (!lista.classList.contains('on')) return;
            const its = lista.querySelectorAll('[data-i]');
            if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(its.length - 1, act + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, act - 1); }
            else if (e.key === 'Enter') { e.preventDefault(); tomar(act < 0 ? 0 : act); return; }
            else if (e.key === 'Escape') { lista.classList.remove('on'); return; }
            its.forEach((x, i) => x.classList.toggle('act', i === act));
        });
        input.addEventListener('blur', () => setTimeout(() => lista.classList.remove('on'), 150));
    }
    const chip = (t, attr) => `<span class="mk-chip aplicado">${esc(t)}<button type="button" ${attr} aria-label="Quitar ${esc(t)}">${ic('x')}</button></span>`;

    function pintarItems() {
        $('prodElegidos').innerHTML = st.items.length ? st.items.map((it, i) => `<div style="display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid var(--border)">
            ${it.imagen ? `<img src="${esc(it.imagen)}" alt="" style="width:38px;height:38px;border-radius:8px;object-fit:cover">` : `<span style="width:38px;height:38px;border-radius:8px;background:var(--surface-2);display:inline-flex;align-items:center;justify-content:center;color:var(--muted)">${ic('tag')}</span>`}
            <span style="flex:1;min-width:0;font-size:13px"><b>${esc(it.nombre)}</b><br><small class="mk-muted">${esc(it.modelo || '')}${it.marca ? ' · ' + esc(it.marca) : ''}</small></span>
            <span class="mk-num" style="font-size:13px">${it.precio > 0 ? money(it.precio) : '<span class="mk-muted">sin precio</span>'}</span>
            <button type="button" class="mk-ico" data-quitar-item="${i}" aria-label="Quitar ${esc(it.nombre)}">${ic('x')}</button></div>`).join('')
            : `<p class="mk-hint">${ic('tag')} Agrega al menos un producto.</p>`;
    }
    buscador($('prodBuscar'), $('prodLista'), R.productos, d => `<span>${esc(d.nombre)} <small>${esc(d.modelo || '')}</small></span><small>${money(d.precio, 0)}</small>`,
        d => { const k = d.tipo_item + '-' + d.id; if (!st.items.some(x => x.clave === k)) st.items.push({ clave: k, nombre: d.nombre, modelo: d.modelo, marca: d.marca, imagen: d.imagen, precio: +d.precio || 0 }); pintarItems(); });
    $('prodElegidos').addEventListener('click', e => { const b = e.target.closest('[data-quitar-item]'); if (b) { st.items.splice(+b.dataset.quitarItem, 1); st.sucio = true; pintarItems(); } });

    function pintarSeg() {
        $('segProdChips').innerHTML = st.segProductos.map((x, i) => chip(x.nombre, `data-qsp="${i}"`)).join('');
    }
    const CATEGORIAS = @json($categoriasSegmento);
    function pintarCategorias() {
        $('segCatChips').innerHTML = CATEGORIAS.length
            ? CATEGORIAS.map(c => `<button type="button" class="mk-cat-chip ${st.segCategorias.includes(+c.id) ? 'on' : ''}" data-cat="${c.id}">${esc(c.nombre)} <span>· ${c.clientes}</span></button>`).join('')
            : '<span class="mk-hint">No hay categorías registradas en el catálogo.</span>';
        $('segCatHint').textContent = st.segCategorias.length ? `${st.segCategorias.length} categoría(s) seleccionada(s)` : 'Selecciona una o varias categorías.';
    }
    function pintarClientesCategoria(clientes = []) {
        const box = $('segCatClientes');
        box.hidden = !st.segCategorias.length;
        if (!st.segCategorias.length) return;
        $('segCatClientesLista').innerHTML = clientes.length
            ? clientes.map(nombre => `<span class="mk-cat-cliente">${esc(nombre)}</span>`).join('')
            : '<span class="mk-hint">No hay clientes elegibles para la selección actual.</span>';
    }
    $('segCatChips').addEventListener('click', e => {
        const b = e.target.closest('[data-cat]'); if (!b) return;
        const id = +b.dataset.cat;
        st.segCategorias = st.segCategorias.includes(id) ? st.segCategorias.filter(x => x !== id) : [...st.segCategorias, id];
        pintarCategorias(); pintarClientesCategoria(); audiencia(); revisarTodo(); st.sucio = true;
    });
    buscador($('segProdBuscar'), $('segProdLista'), R.productos, d => `<span>${esc(d.nombre)} <small>${esc(d.modelo || '')}</small></span>`,
        d => { const k = d.tipo_item + '-' + d.id; if (!st.segProductos.some(x => x.clave === k)) st.segProductos.push({ clave: k, nombre: d.nombre }); pintarSeg(); audiencia(); });
    document.querySelector('[data-paso="2"]').addEventListener('click', e => {
        const a = e.target.closest('[data-qsp]'), b = e.target.closest('[data-qcl]');
        if (a) { st.segProductos.splice(+a.dataset.qsp, 1); pintarSeg(); audiencia(); }
        if (b) { st.clientes.splice(+b.dataset.qcl, 1); pintarSeg(); audiencia(); }
    });

    function filtros() {
        const s = seg();
        return { modo: s === 'manual' ? 'manual' : 'segmento', segmento: s === 'manual' ? null : s, dias: $('dias').value, min_compras: $('min_compras').value,
                 monto_min: $('monto_min').value, monto_max: $('monto_max').value, productos: st.segProductos.map(x => x.clave), categorias: st.segCategorias, clientes: st.clientes.map(x => x.id) };
    }
    function mostrarSeg() { const s = seg(); document.querySelectorAll('[data-seg]').forEach(el => el.hidden = !el.dataset.seg.split(' ').includes(s)); }
    document.querySelectorAll('[name="seg_ui"]').forEach(r => r.addEventListener('change', () => { mostrarSeg(); audiencia(); }));
    ['dias', 'min_compras', 'monto_min', 'monto_max'].forEach(id => $(id).addEventListener('input', () => audiencia()));

    const audiencia = debounce(async () => {
        $('audN').textContent = '…';
        try {
            const d = await api(R.audiencia, { method: 'POST', body: { filtros: filtros() } });
            st.aud = d;
            revisarTodo();
            pintarClientesCategoria(d.muestra || []);
            $('audN').textContent = d.elegibles.toLocaleString('es-MX');
            const e = d.excluidos, partes = [];
            if (e.sin_consentimiento) partes.push(`${e.sin_consentimiento} sin consentimiento`);
            if (e.baja) partes.push(`${e.baja} de baja`);
            if (e.sin_telefono) partes.push(`${e.sin_telefono} sin teléfono`);
            if (e.duplicado) partes.push(`${e.duplicado} repetidos`);
            $('audExcl').textContent = partes.length ? 'Excluidos: ' + partes.join(' · ') : (d.base ? 'Sin exclusiones' : 'Nadie en el segmento');
            if (st.paso === 4) revision();
        } catch (er) { $('audN').textContent = '—'; $('audExcl').innerHTML = `<button type="button" class="mk-link" id="audRe">Reintentar</button>`; $('audRe').onclick = audiencia; }
    }, 300);

    // Conteo real de cada segmento rápido
    api(R.segmentos).then(d => Object.entries(d).forEach(([k, v]) => { const el = document.querySelector(`[data-cnt="${k}"]`); if (el) el.textContent = v.toLocaleString('es-MX'); }))
        .catch(() => document.querySelectorAll('[data-cnt]').forEach(el => { if (el.textContent === '…') el.textContent = ''; }));

    // ---------- Vista previa ----------
    function cuponSel() { const o = $('cupon_id').selectedOptions[0]; return o && o.value ? o : null; }
    function vistaPrevia() {
        const o = cuponSel();
        $('cupon_exclusivo').value = o && o.dataset.molde === '1' ? 1 : 0;
        $('cuponNota').textContent = o ? (o.dataset.molde === '1' ? 'Cada cliente recibe su propio código.' : 'Mismo código para todos.') : '';
        let codigo = o ? o.dataset.codigo + (o.dataset.molde === '1' ? '-XXXXXX' : '') : 'sin código: el precio ya incluye la promoción';
        const fin = $('vigencia_fin').value;
        const vence = (o && o.dataset.vence) || (fin ? fin.slice(8, 10) + '/' + fin.slice(5, 7) + '/' + fin.slice(0, 4) : 'agotar existencias');
        const oferta = $('mensaje').value.replace(/\s+/g, ' ').trim() || '…';
        let t = PLANTILLA;
        ['María', oferta, codigo, vence].forEach((v, i) => { t = t.split('@{{' + (i + 1) + '}}').join(v); });
        $('pvTxt').textContent = t;
        $('msgCuenta').textContent = $('mensaje').value.length;
    }
    ['mensaje', 'vigencia_fin'].forEach(id => $(id).addEventListener('input', vistaPrevia));
    $('cupon_id').addEventListener('change', vistaPrevia);
    $('plantilla').addEventListener('change', () => { usarPlantilla(); vistaPrevia(); });
    usarPlantilla();
    vistaPrevia();
    $('imagen').addEventListener('change', e => { const f = e.target.files[0]; if (f && $('pvImg')) $('pvImg').src = URL.createObjectURL(f); });

    function progVis() { $('progBox').hidden = cuando() !== 'programar'; }
    document.querySelectorAll('[name="cuando_ui"]').forEach(r => r.addEventListener('change', progVis));

    // ---------- Pasos ----------
    function err(c, m) { const e = document.querySelector(`[data-err="${c}"]`); if (e) e.textContent = m; }
    function validar(n) {
        document.querySelectorAll('[data-err]').forEach(e => e.textContent = '');
        let ok = true;
        const mal = (c, m) => { err(c, m); ok = false; };
        if (n === 1) {
            if (!$('nombre').value.trim()) mal('nombre', 'Ponle un nombre.');
            if (!$('mensaje').value.trim()) mal('mensaje', 'Escribe el texto de la oferta.');
            if (!st.items.length) mal('items', 'Agrega al menos un producto.');
        }
        if (n === 2) {
            if (seg() === 'manual' && !st.clientes.length) mal('filtros', 'Elige al menos un cliente.');
            if (seg() === 'productos' && !st.segProductos.length) mal('filtros', 'Elige al menos un producto.');
        }
        if (n === 3) {
            const fin = $('vigencia_fin').value, ini = $('vigencia_inicio').value;
            if (fin && new Date(fin) <= new Date()) mal('vigencia_fin', 'Debe cerrar en el futuro.');
            if (fin && ini && fin <= ini) mal('vigencia_fin', 'Debe cerrar después de abrir.');
            if (cuando() === 'programar') {
                const p = $('programar_para').value;
                if (!p) mal('programar_para', 'Elige fecha y hora.');
                else if (new Date(p) <= new Date()) mal('programar_para', 'Debe ser en el futuro.');
            }
        }
        return ok;
    }
    function irA(n) {
        st.paso = n;
        document.querySelectorAll('[data-paso]').forEach(p => p.hidden = +p.dataset.paso !== n);
        document.querySelectorAll('.mk-step').forEach(s => { const k = +s.dataset.ir; s.toggleAttribute('aria-current', false); if (k === n) s.setAttribute('aria-current', 'step'); s.classList.toggle('hecho', k < n); });
        $('atras').style.visibility = n === 1 ? 'hidden' : 'visible';
        $('sig').innerHTML = n < 4 ? 'Siguiente' : ic('check') + (cuando() === 'programar' ? 'Guardar y programar' : @json($editando ? 'Guardar cambios' : 'Guardar borrador'));
        if (n === 4) revision();
        window.scrollTo({ top: document.getElementById('campForm').offsetTop - 70, behavior: 'smooth' });
    }
    document.querySelectorAll('.mk-step').forEach(s => s.addEventListener('click', () => {
        const k = +s.dataset.ir;
        if (k < st.paso) return irA(k);
        for (let i = st.paso; i < k; i++) { if (!validar(i)) return irA(i); }
        irA(k);
    }));
    $('atras').addEventListener('click', () => irA(Math.max(1, st.paso - 1)));
    $('sig').addEventListener('click', () => {
        if (st.paso < 4) { if (validar(st.paso)) irA(st.paso + 1); return; }
        for (let i = 1; i <= 3; i++) { if (!validar(i)) return irA(i); }
        // Con un punto en rojo no se guarda: se dice qué falta.
        if (revisarTodo()) {
            const primero = revisiones().find(x => x.nivel === 'error');
            toast('Falta corregir: ' + primero.texto, 'warn');
            if (primero.paso <= 3) irA(primero.paso);
            return;
        }
        enviar();
    });

    // ===== Elegir clientes: lista con casillas y si cada uno puede recibir =====
    const cl = { lista: null, filtro: '' };
    async function cargarClientes() {
        if (cl.lista) return;
        $('cliTabla').innerHTML = '<div class="mk-clsel-vacio">Cargando clientes…</div>';
        try { cl.lista = (await api(R.clientesLista)).clientes || []; } catch (e) { cl.lista = []; }
        pintarClientes();
    }
    function visiblesCl() {
        const q = cl.filtro.trim().toLowerCase();
        return (cl.lista || []).filter(c => !q || (c.nombre + ' ' + (c.telefono_buscar || '')).toLowerCase().includes(q));
    }
    function pintarClientes() {
        if (!cl.lista) return;
        const elegidos = new Set(st.clientes.map(x => x.id));
        const filas = visiblesCl();
        $('cliTabla').innerHTML = filas.length ? filas.map(c => `<label class="mk-clsel-fila ${c.estado !== 'ok' ? 'no' : ''}">
                <input type="checkbox" data-cli="${c.id}" ${elegidos.has(c.id) ? 'checked' : ''} ${c.estado !== 'ok' ? 'disabled' : ''}>
                <span class="n"><b>${esc(c.nombre)}</b><small>${esc(c.telefono || 'Sin teléfono')}</small></span>
                <span class="mk-badge ${c.estado === 'ok' ? 'ok' : 'warn'}">${esc(c.motivo)}</span>
            </label>`).join('') : '<div class="mk-clsel-vacio">Ningún cliente coincide.</div>';
        const total = (cl.lista || []).filter(c => c.estado === 'ok').length;
        $('cliCuenta').textContent = `${st.clientes.length} seleccionado(s) de ${total} que pueden recibir`;
    }
    $('cliFiltro').addEventListener('input', e => { cl.filtro = e.target.value; pintarClientes(); });
    $('cliTabla').addEventListener('change', e => {
        const cb = e.target.closest('[data-cli]'); if (!cb) return;
        const c = cl.lista.find(x => x.id === +cb.dataset.cli);
        if (cb.checked) { if (!st.clientes.some(x => x.id === c.id)) st.clientes.push({ id: c.id, nombre: c.nombre }); }
        else st.clientes = st.clientes.filter(x => x.id !== c.id);
        pintarClientes(); audiencia(); revisarTodo();
    });
    $('cliTodos').addEventListener('click', () => {
        visiblesCl().filter(c => c.estado === 'ok').forEach(c => { if (!st.clientes.some(x => x.id === c.id)) st.clientes.push({ id: c.id, nombre: c.nombre }); });
        pintarClientes(); audiencia(); revisarTodo();
    });
    $('cliNinguno').addEventListener('click', () => {
        const fuera = new Set(visiblesCl().map(c => c.id));
        st.clientes = st.clientes.filter(x => !fuera.has(x.id));
        pintarClientes(); audiencia(); revisarTodo();
    });
    document.querySelectorAll('[name="seg_ui"]').forEach(r => r.addEventListener('change', () => { if (seg() === 'manual') cargarClientes(); }));
    if (seg() === 'manual') cargarClientes();

    // ===== ¿Está todo bien? Revisión en vivo con lo que falta o conviene revisar =====
    const WA = @json($estadoWa);
    function revisiones() {
        const r = [], add = (nivel, texto, paso) => r.push({ nivel, texto, paso });
        const nombre = $('nombre').value.trim(), msg = $('mensaje').value.trim();
        if (!nombre) add('error', 'Ponle un nombre interno a la campaña.', 1);
        if (!msg) add('error', 'Escribe el texto de la oferta.', 1);
        else if (msg.length > 600) add('error', 'El texto de la oferta pasa de 600 caracteres.', 1);
        else if (msg.length < 25 || !/\s/.test(msg)) add('warn', 'El texto de la oferta es muy corto o parece de prueba («' + msg.slice(0, 20) + '»). Así le llegará al cliente.', 1);
        else add('ok', 'Texto de la oferta listo.', 1);

        if (!st.items.length) add('error', 'Agrega al menos un producto a la oferta.', 1);
        else add('ok', st.items.length + ' producto(s) en la oferta.', 1);

        const img = $('imagen').files[0];
        if (img && img.size > 5 * 1024 * 1024) add('error', 'La imagen pesa más de 5 MB.', 1);
        else if (img && !/^image\/(jpeg|png)$/.test(img.type)) add('error', 'La imagen debe ser JPG o PNG.', 1);
        else if (!img && !@json((bool) $campana->imagen_path) && (PLANTILLAS[$('plantilla').value] || {}).imagen) add('warn', 'Sin imagen: se enviará el logo de Obsidiana.', 1);
        else add('ok', 'Imagen lista.', 1);

        const o = cuponSel();
        if (!o) add('warn', 'Sin cupón: el mensaje dirá «sin código: el precio ya incluye la promoción».', 1);
        else add('ok', 'Cupón ' + o.dataset.codigo + '.', 1);

        const fin = $('vigencia_fin').value, ini = $('vigencia_inicio').value;
        if (fin && new Date(fin) < new Date()) add('error', 'La fecha de cierre de la oferta ya pasó.', 3);
        else if (ini && fin && ini > fin) add('error', 'La oferta cierra antes de abrir: revisa las fechas.', 3);
        else if (!fin) add('warn', 'Sin fecha de cierre: el mensaje dirá «válido hasta agotar existencias».', 3);
        else add('ok', 'Vigencia hasta ' + fin.slice(8, 10) + '/' + fin.slice(5, 7) + '/' + fin.slice(0, 4) + '.', 3);

        if (seg() === 'manual' && !st.clientes.length) add('error', 'Elige al menos un cliente en «Elegir clientes».', 2);
        else if (st.aud && st.aud.elegibles === 0) add('error', 'Ningún cliente recibiría esta campaña con los destinatarios elegidos.', 2);
        else if (st.aud) {
            const e = st.aud.excluidos, fuera = (e.baja || 0) + (e.sin_telefono || 0) + (e.sin_consentimiento || 0);
            add(fuera ? 'warn' : 'ok', st.aud.elegibles + ' cliente(s) la recibirían' + (fuera ? ` (${fuera} quedan fuera: sin teléfono o de baja)` : '') + '.', 2);
        }

        if (cuando() === 'programar') {
            const p = $('programar_para').value;
            if (!p) add('error', 'Elige la fecha y hora de envío.', 3);
            else if (new Date(p) < new Date(Date.now() + 4 * 60000)) add('error', 'La hora de envío debe ser al menos 5 minutos después de ahora.', 3);
            else add('ok', 'Se enviará sola el ' + p.replace('T', ' a las ') + '.', 3);
        }

        if (!WA.real) add('warn', 'WhatsApp está en modo simulado: no saldrá ningún mensaje.', 4);
        else if (WA.soloPrueba) add('warn', 'Modo prueba: solo llegará a los números de prueba.', 4);
        return r;
    }
    function revisarTodo() {
        const r = revisiones(), errores = r.filter(x => x.nivel === 'error').length, avisos = r.filter(x => x.nivel === 'warn').length;
        const icono = { ok: '✓', warn: '!', error: '✕' };
        const html = r.map(x => `<li class="mk-chk-${x.nivel}" data-ir-paso="${x.paso}"><span class="i" aria-hidden="true">${icono[x.nivel]}</span><span>${esc(x.texto)}</span></li>`).join('');
        ['chkLista', 'chkLista4'].forEach(id => { if ($(id)) $(id).innerHTML = html; });
        const titulo = errores ? `Falta corregir ${errores} punto(s)` : (avisos ? `Lista, con ${avisos} aviso(s) para revisar` : 'Todo está bien');
        ['chkTitulo', 'chkTitulo4'].forEach(id => { if ($(id)) { $(id).textContent = titulo; $(id).className = 'mk-chk-t ' + (errores ? 'error' : (avisos ? 'warn' : 'ok')); } });
        return errores;
    }
    document.addEventListener('click', e => { const li = e.target.closest('[data-ir-paso]'); if (li && +li.dataset.irPaso <= 3) irA(+li.dataset.irPaso); });
    $('campForm').addEventListener('input', revisarTodo);
    $('campForm').addEventListener('change', revisarTodo);

    function revision() {
        const o = cuponSel(), s = document.querySelector('[name="seg_ui"]:checked')?.closest('.mk-opt')?.querySelector('b')?.textContent?.trim();
        const filas = [
            ['Campaña', $('nombre').value], ['Productos', st.items.map(x => x.nombre).join(', ')],
            ['Cupón', o ? `${o.dataset.codigo} · ${o.dataset.desc}${o.dataset.molde === '1' ? ' · código por cliente' : ''}` : 'Sin cupón'],
            ['Destinatarios', `${s}${st.aud ? ' · ' + st.aud.elegibles + ' cliente(s) hoy' : ''}`],
            ['Vigencia', `${$('vigencia_inicio').value ? $('vigencia_inicio').value.replace('T', ' ') : 'Desde el envío'} – ${$('vigencia_fin').value ? $('vigencia_fin').value.replace('T', ' ') : 'sin fecha'}`],
            ['Envío', cuando() === 'programar' ? 'Programado ' + $('programar_para').value.replace('T', ' ') : 'Después (borrador)'],
        ];
        $('rev').innerHTML = filas.map(([k, v]) => `<li><span class="k">${k}</span><span class="v" style="max-width:65%">${esc(v)}</span></li>`).join('');
    }

    function enviar() {
        const box = $('ocultos'); box.innerHTML = '';
        const add = (n, v) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; box.appendChild(i); };
        st.items.forEach(it => add('items[]', it.clave));
        const fl = filtros();
        $('f_modo').value = fl.modo; $('f_segmento').value = fl.segmento || 'todos';
        if (fl.modo === 'segmento' && fl.segmento === 'productos') st.segProductos.forEach(p => add('filtros[productos][]', p.clave));
        if (st.segCategorias.length) st.segCategorias.forEach(id => add('filtros[categorias][]', id));
        if (fl.modo === 'manual') st.clientes.forEach(c => add('filtros[clientes][]', c.id));
        $('programar_para_h').value = cuando() === 'programar' ? $('programar_para').value : '';
        if ($('quitarProg')) $('quitarProg').value = cuando() === 'programar' ? 0 : 1;
        st.enviando = true;
        $('sig').disabled = true; $('sig').textContent = 'Guardando…';
        $('campForm').submit();
    }

    // Cambios sin guardar
    $('campForm').addEventListener('input', () => st.sucio = true);
    $('campForm').addEventListener('change', () => st.sucio = true);
    document.addEventListener('click', async e => {
        const a = e.target.closest('a[href]');
        if (!a || !st.sucio || st.enviando || a.target === '_blank' || a.closest('.mk-ac-list')) return;
        e.preventDefault();
        if (await confirmar({ title: 'Salir sin guardar', message: 'Los cambios de la campaña se perderán.', confirmText: 'Salir', cancelText: 'Seguir editando', danger: true })) { st.enviando = true; location.href = a.href; }
    }, true);
    window.addEventListener('beforeunload', e => { if (st.sucio && !st.enviando) { e.preventDefault(); e.returnValue = ''; } });

    pintarItems(); pintarSeg(); pintarCategorias(); pintarClientesCategoria(); mostrarSeg(); vistaPrevia(); progVis(); audiencia(); revisarTodo();
    // Si el servidor regresó errores, abrir el paso que los tiene.
    const pasoErr = @json($errors->has('filtros.clientes') ? 2 : ($errors->hasAny(['vigencia_fin', 'programar_para']) ? 3 : 1));
    irA(@json($errors->any()) ? pasoErr : 1);
    st.sucio = false;
})();
</script>
@endsection
