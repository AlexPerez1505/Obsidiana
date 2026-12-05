@extends('structure.Configuracion.layout')


@section('title', 'Catálogos')
@section('page-title', 'Catálogos')

@section('configuracion_content')
    {{-- Las categorías sueltas se retiraron: clientes, congresos y promociones
         se clasifican con el catálogo de equipo (tipo de equipo). --}}

    @include('structure.Configuracion.Catalogos._catalogo_equipo')

    {{-- ===================== Modales de categoría =====================
         Los formularios apuntan a las mismas rutas de siempre. Si el
         navegador no ejecuta el script, los enlaces siguen abriendo la
         pagina completa, que sigue existiendo. --}}

    <dialog class="cfg-modal" id="modalCatCrear" aria-labelledby="modalCatCrearT">
        <form method="POST" action="{{ route('configuracion.categorias.store') }}" class="cfg-modal-box">
            @csrf
            <input type="hidden" name="_modal" value="crear">

            <div class="cfg-modal-head">
                <h3 id="modalCatCrearT">Nueva categoría</h3>
                <button type="button" class="cfg-modal-x" data-cerrar aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="cfg-modal-body">
                <label for="catCrearNombre">Nombre</label>
                <input id="catCrearNombre" type="text" name="name" required maxlength="255" autocomplete="off"
                       placeholder="Ingrese el nombre de la categoría"
                       value="{{ old('_modal') === 'crear' ? old('name') : '' }}">
                @if (old('_modal') === 'crear')
                    @error('name')<p class="err">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="cfg-modal-foot">
                <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                <button type="submit" class="btn">Guardar categoría</button>
            </div>
        </form>
    </dialog>

    <dialog class="cfg-modal" id="modalCatEditar" aria-labelledby="modalCatEditarT">
        <form method="POST" class="cfg-modal-box" data-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="editar">
            {{-- Guarda a que categoria apunta el formulario, para reabrir el modal si falla la validacion. --}}
            <input type="hidden" name="_url" data-url-field>

            <div class="cfg-modal-head">
                <h3 id="modalCatEditarT">Editar categoría</h3>
                <button type="button" class="cfg-modal-x" data-cerrar aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="cfg-modal-body">
                <label for="catEditarNombre">Nombre</label>
                <input id="catEditarNombre" type="text" name="name" required maxlength="255" autocomplete="off"
                       placeholder="Ingrese el nombre de la categoría">
                @if (old('_modal') === 'editar')
                    @error('name')<p class="err">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="cfg-modal-foot">
                <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                <button type="submit" class="btn">Guardar cambios</button>
            </div>
        </form>
    </dialog>

    <dialog class="cfg-modal" id="modalCatEliminar" aria-labelledby="modalCatEliminarT">
        <form method="POST" class="cfg-modal-box" data-form>
            @csrf
            @method('DELETE')

            <div class="cfg-modal-head">
                <h3 id="modalCatEliminarT">Eliminar categoría</h3>
                <button type="button" class="cfg-modal-x" data-cerrar aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="cfg-modal-body">
                <div class="danger-box" style="margin:0;">
                    <div class="cfg-del">
                        <span class="cfg-del-ico">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M10 11v6M14 11v6"/></svg>
                        </span>
                        <div>
                            <div class="cfg-del-name" data-nombre>—</div>
                            <div class="cfg-del-note">Esta acción no se puede deshacer.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cfg-modal-foot">
                <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                <button type="submit" class="btn btn--danger">Eliminar categoría</button>
            </div>
        </form>
    </dialog>

    @if ($errors->any() && old('_modal'))
        <span id="cfgReabrir" data-modal="{{ old('_modal') }}" data-url="{{ old('_url') }}" hidden></span>
    @endif

    <style>
        /* =====================================================================
           Catálogo de equipo: diseño plano con los tokens del panel, sin
           iconos decorativos. Los selects usan .ob-select (ver script abajo).
           ===================================================================== */

        /* ---------- Tarjeta y encabezado ---------- */
        .eq-card,
        :root[data-theme="light"] .eq-card,
        :root[data-theme="dark"] .eq-card { margin-top:22px; padding:26px 26px 24px; border-radius:16px; }

        .eq-head { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; flex-wrap:wrap;
                   padding-bottom:20px; border-bottom:1px solid var(--border); }
        .eq-titulo { margin:0; font-size:21px; font-weight:700; letter-spacing:-.02em; color:var(--text); }
        .eq-intro { margin:5px 0 0; color:var(--muted); font-size:13.5px; line-height:1.5; }

        .eq-ruta { display:flex; align-items:center; gap:8px; margin:0; padding:0; list-style:none; counter-reset:paso; }
        .eq-ruta li { display:flex; align-items:center; gap:7px; color:var(--muted); font-size:12.5px; font-weight:600;
                      counter-increment:paso; white-space:nowrap; }
        .eq-ruta li::before { content:counter(paso); display:grid; place-items:center; width:20px; height:20px;
                              border-radius:50%; background:var(--primary-soft); color:var(--primary);
                              font-size:11px; font-weight:700; }
        .eq-ruta li:not(:last-child)::after { content:''; width:16px; height:1px; margin-left:1px; background:var(--border); }

        /* ---------- Buscador y filtros ---------- */
        .eq-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
        .eq-search { margin:22px 0 14px; }
        .eq-search input { width:100%; height:46px; padding:0 16px; border:1px solid var(--border); border-radius:12px;
                           background:var(--surface-2); color:var(--text); font:inherit; font-size:14.5px; outline:none;
                           transition:border-color .15s ease, box-shadow .15s ease, background .15s ease; }
        .eq-search input::placeholder { color:var(--muted); }
        .eq-search input:hover { border-color:color-mix(in srgb, var(--primary) 30%, var(--border)); }
        .eq-search input:focus { background:var(--surface); border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }

        .eq-toolbar { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)) auto; gap:12px; align-items:end; margin-bottom:22px; }
        .eq-campo { display:flex; flex-direction:column; gap:6px; min-width:0; }
        .eq-campo-label { color:var(--muted); font-size:11.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
        .eq-limpiar { height:42px; padding:0 16px; border-radius:10px; font-weight:600; white-space:nowrap; }

        /* Un filtro con valor se distingue de los que están en "Todos". */
        .eq-toolbar .ob-select:not(.vacio) .ob-select-btn { border-color:color-mix(in srgb, var(--primary) 45%, var(--border));
                                                            background:var(--primary-soft); color:var(--primary); font-weight:600; }
        .eq-toolbar .ob-select:not(.vacio) .ob-select-btn::after { border-color:var(--primary); }

        /* ---------- Columnas ---------- */
        .eq-item[hidden], .eq-vacio[hidden] { display:none; }
        .eq-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:14px; align-items:start; }
        .eq-col { display:flex; flex-direction:column; min-width:0; overflow:hidden;
                  border:1px solid var(--border); border-radius:14px; background:var(--surface); }
        .eq-col-head { display:flex; align-items:center; gap:10px; padding:15px 16px 13px; border-bottom:1px solid var(--border); }
        .eq-col-head h3 { margin:0; color:var(--text); font-size:14.5px; font-weight:700; letter-spacing:-.01em; }
        .eq-num { margin-left:auto; padding:2px 9px; border-radius:999px; background:var(--primary-soft); color:var(--primary);
                  font-size:12px; font-weight:700; font-variant-numeric:tabular-nums; }

        .eq-list { max-height:380px; overflow-y:auto; padding:6px; }
        .eq-item { display:flex; align-items:center; gap:8px; padding:9px 8px 9px 11px; border-radius:9px;
                   transition:background .12s ease; }
        .eq-item:hover { background:var(--surface-2); }
        .eq-item-txt { flex:1; min-width:0; display:flex; flex-direction:column; gap:2px; }
        .eq-item-name { overflow:hidden; color:var(--text); font-size:13.5px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
        .eq-item-meta { overflow:hidden; color:var(--muted); font-size:12px; text-overflow:ellipsis; white-space:nowrap; }

        /* Los tres puntos aparecen al pasar por el renglón; en pantallas
           táctiles se quedan siempre visibles. */
        .eq-item .congress-menu { opacity:0; transition:opacity .12s ease; }
        .eq-item:hover .congress-menu, .eq-item:focus-within .congress-menu, .eq-item .congress-menu.open { opacity:1; }
        @media (hover:none) { .eq-item .congress-menu { opacity:1; } }
        .eq-item .congress-menu-trigger { width:28px; height:28px; }
        .eq-item .congress-menu-trigger svg { width:16px; height:16px; }
        .eq-item .congress-menu-item svg { display:none; }

        .eq-vacio { margin:0; padding:26px 10px; color:var(--muted); font-size:13px; text-align:center; }

        .eq-add { width:100%; padding:12px; border:0; border-top:1px solid var(--border); background:none;
                  color:var(--primary); font-family:inherit; font-size:13px; font-weight:700; cursor:pointer;
                  transition:background .15s ease; }
        .eq-add:hover { background:var(--primary-soft); }
        .eq-add:focus-visible { outline:2px solid var(--primary); outline-offset:-2px; }
        .eq-add:disabled { color:var(--muted); cursor:not-allowed; background:none; }

        /* ---------- Select con buscador (.ob-select) ---------- */
        .ob-select { position:relative; min-width:0; }
        .ob-select > select { position:absolute; inset:0; width:100%; height:100%; margin:0; opacity:0; pointer-events:none; }
        .ob-select-btn { position:relative; display:flex; align-items:center; width:100%; height:42px; padding:0 38px 0 13px;
                         border:1px solid var(--border); border-radius:10px; background:var(--surface); color:var(--text);
                         font:inherit; font-size:14px; text-align:left; cursor:pointer;
                         transition:border-color .15s ease, box-shadow .15s ease, background .15s ease; }
        .ob-select-btn::after { content:''; position:absolute; right:15px; top:50%; width:7px; height:7px;
                                border-right:1.6px solid var(--muted); border-bottom:1.6px solid var(--muted);
                                transform:translateY(-70%) rotate(45deg); transition:transform .18s ease; }
        .ob-select.abierto .ob-select-btn::after { transform:translateY(-25%) rotate(-135deg); }
        .ob-select-btn:hover { border-color:color-mix(in srgb, var(--primary) 35%, var(--border)); }
        .ob-select-btn:focus-visible,
        .ob-select.abierto .ob-select-btn { outline:none; border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
        .ob-select-txt { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .ob-select.vacio .ob-select-txt { color:var(--muted); }
        .ob-select-btn:disabled { background:var(--surface-2); color:var(--muted); cursor:not-allowed; border-color:var(--border); box-shadow:none; }
        .ob-select.invalido .ob-select-btn { border-color:var(--danger); box-shadow:0 0 0 3px var(--danger-soft); }

        .ob-select-panel { position:fixed; z-index:1000; display:flex; flex-direction:column; overflow:hidden;
                           border:1px solid var(--border); border-radius:12px; background:var(--surface);
                           box-shadow:0 18px 44px rgba(17,24,39,.16); animation:obSelIn .14s ease-out; }
        :root[data-theme="dark"] .ob-select-panel { box-shadow:0 18px 44px rgba(0,0,0,.55); }
        .ob-select-panel[hidden] { display:none; }
        @keyframes obSelIn { from { opacity:0; transform:translateY(-4px); } }
        .ob-select-buscar { flex:0 0 auto; height:36px; margin:8px 8px 2px; padding:0 11px; border:1px solid var(--border);
                            border-radius:8px; background:var(--surface-2); color:var(--text); font:inherit; font-size:13.5px; outline:none; }
        .ob-select-buscar:focus { border-color:var(--primary); background:var(--surface); }
        .ob-select-buscar[hidden] { display:none; }
        .ob-select-lista { flex:1 1 auto; min-height:0; overflow-y:auto; padding:6px; overscroll-behavior:contain; }
        .ob-select-op { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 10px;
                        border-radius:7px; color:var(--text); font-size:13.5px; cursor:pointer; }
        .ob-select-op[hidden], .ob-select-grupo[hidden], .ob-select-nada[hidden] { display:none; }
        .ob-select-op.todos { color:var(--muted); }
        .ob-select-op.marcada { background:var(--surface-2); }
        .ob-select-op[aria-selected="true"] { color:var(--primary); font-weight:700; }
        .ob-select-op[aria-selected="true"]::after { content:''; flex:0 0 auto; width:5px; height:9px; margin:0 3px 3px 0;
                                                     border-right:2px solid currentColor; border-bottom:2px solid currentColor; transform:rotate(45deg); }
        .ob-select-op[aria-disabled="true"] { color:var(--muted); cursor:default; }
        .ob-select-grupo { padding:10px 10px 4px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
        .ob-select-nada { padding:16px 10px; color:var(--muted); font-size:13px; text-align:center; }

        /* ---------- Modales ---------- */
        .cfg-modal { padding:0; border:0; background:transparent; max-width:none; max-height:none; overflow:visible; }
        .cfg-modal::backdrop { background:rgba(2,6,23,.45); backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); }
        .cfg-modal[open] { animation:cfgModalIn .18s cubic-bezier(.2,.8,.2,1); }
        @keyframes cfgModalIn { from { opacity:0; transform:translateY(8px) scale(.98); } }

        .cfg-modal-box { width:min(480px, calc(100vw - 32px)); overflow:hidden; border:1px solid var(--border); border-radius:16px;
                         background:var(--surface); box-shadow:0 30px 70px rgba(17,24,39,.22); }
        :root[data-theme="dark"] .cfg-modal-box { box-shadow:0 30px 70px rgba(0,0,0,.6); }

        .cfg-modal-head { display:flex; align-items:center; gap:12px; padding:20px 22px 4px; }
        .cfg-modal-head h3 { margin:0; color:var(--text); font-size:18px; font-weight:700; letter-spacing:-.015em; }
        .cfg-modal-x { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; margin-left:auto;
                       padding:0; border:0; border-radius:8px; background:none; color:var(--muted); cursor:pointer;
                       transition:background .15s ease, color .15s ease; }
        .cfg-modal-x svg { width:17px; height:17px; }
        .cfg-modal-x:hover { background:var(--surface-2); color:var(--text); }

        .cfg-modal-body { padding:16px 22px 22px; }
        .cfg-modal-body > label { display:block; margin-bottom:6px; color:var(--muted); font-size:11.5px; font-weight:700;
                                  letter-spacing:.05em; text-transform:uppercase; }
        .cfg-modal-body input[type="text"] { width:100%; height:42px; padding:0 13px; border:1px solid var(--border); border-radius:10px;
                                             background:var(--surface); color:var(--text); font:inherit; font-size:14px; outline:none;
                                             transition:border-color .15s ease, box-shadow .15s ease; }
        .cfg-modal-body input[type="text"]:hover { border-color:color-mix(in srgb, var(--primary) 35%, var(--border)); }
        .cfg-modal-body input[type="text"]:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
        .cfg-modal-body .eq-mt { margin-top:16px; }
        .cfg-modal-body .eq-nota { margin:10px 0 0; color:var(--muted); font-size:12.5px; line-height:1.5; }

        .cfg-modal-body > label.eq-check { display:flex; align-items:flex-start; gap:10px; margin-bottom:0; padding:12px 14px;
                                           border:1px solid var(--border); border-radius:10px; background:var(--surface-2);
                                           color:var(--text); font-size:13.5px; font-weight:500; letter-spacing:0;
                                           text-transform:none; line-height:1.45; cursor:pointer; }
        .eq-check input[type="checkbox"] { flex:0 0 auto; width:16px; height:16px; margin:2px 0 0; accent-color:var(--primary); cursor:pointer; }

        .cfg-modal-foot { display:flex; justify-content:flex-end; align-items:center; gap:10px; padding:14px 22px;
                          border-top:1px solid var(--border); background:var(--surface-2); }
        .cfg-modal-foot .btn { height:40px; padding:0 18px; border-radius:10px; font-weight:600; }

        .cfg-del-ico { display:none; }
        .cfg-del-name { color:var(--text); font-size:15px; font-weight:700; overflow-wrap:anywhere; }
        .cfg-del-note { margin-top:3px; color:var(--muted); font-size:13px; }

        /* ---------- Responsivo ---------- */
        @media (max-width:1200px) {
            .eq-grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
            .eq-toolbar { grid-template-columns:repeat(2, minmax(0,1fr)); }
            .eq-limpiar { grid-column:1 / -1; justify-self:end; }
        }
        @media (max-width:680px) {
            .eq-card, :root[data-theme="light"] .eq-card, :root[data-theme="dark"] .eq-card { padding:18px 16px; }
            .eq-grid, .eq-toolbar { grid-template-columns:1fr; }
            .eq-limpiar { justify-self:stretch; }
            .eq-ruta { flex-wrap:wrap; }
            .cfg-modal-foot { flex-direction:column-reverse; align-items:stretch; }
            .cfg-modal-foot .btn { width:100%; }
        }
        @media (prefers-reduced-motion:reduce) {
            .cfg-modal[open], .ob-select-panel { animation:none; }
            .eq-add, .eq-item, .ob-select-btn, .ob-select-btn::after { transition:none; }
        }
    </style>

    <script>
        (function () {
            var mCrear = document.getElementById('modalCatCrear');
            var mEditar = document.getElementById('modalCatEditar');
            var mEliminar = document.getElementById('modalCatEliminar');

            function abrir(modal) {
                if (typeof modal.showModal === 'function') { modal.showModal(); }
                else { modal.setAttribute('open', ''); }
            }

            // Cierra el menu de tres puntos que quedo abierto detras del modal.
            function cerrarMenus() {
                document.querySelectorAll('.congress-menu.open').forEach(function (m) {
                    m.classList.remove('open');
                    m.classList.remove('open-up');
                    var t = m.querySelector('.congress-menu-trigger');
                    if (t) t.setAttribute('aria-expanded', 'false');
                });
            }

            // Cierre comun a todos los modales de la pantalla.
            document.querySelectorAll('.cfg-modal').forEach(function (modal) {
                modal.querySelectorAll('[data-cerrar]').forEach(function (b) {
                    b.addEventListener('click', function () { modal.close(); });
                });
                // Clic en el fondo oscuro: el evento apunta al propio <dialog>.
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) modal.close();
                });
            });

            // ---- Disparadores genericos del catalogo de equipo ----
            // data-modal-abrir dice que modal, data-url a donde envia el
            // formulario y data-valores con que llenarlo.
            var marcasPorSubtipo = window.EQ_MARCAS_POR_SUBTIPO || {};

            function llenarMarcas(modal, marcaElegida) {
                var selSub = modal.querySelector('[data-cascada-subtipo]');
                var selMarca = modal.querySelector('[data-cascada-marca]');
                if (!selSub || !selMarca) return;

                var lista = marcasPorSubtipo[selSub.value] || [];
                selMarca.innerHTML = '';
                if (modal.id === 'modalModeloCrear') {
                    modal.querySelector('button[type="submit"]').disabled = !lista.length;
                }

                if (!lista.length) {
                    var vacio = document.createElement('option');
                    vacio.value = '';
                    vacio.textContent = selSub.value ? 'Ese subtipo aún no tiene marcas' : 'Primero selecciona un subtipo';
                    selMarca.appendChild(vacio);
                    selMarca.disabled = true;
                    return;
                }

                selMarca.disabled = false;
                lista.forEach(function (m) {
                    var op = document.createElement('option');
                    op.value = m.id;
                    op.textContent = m.name;
                    selMarca.appendChild(op);
                });

                if (marcaElegida) selMarca.value = marcaElegida;
            }

            document.querySelectorAll('[data-cascada-subtipo]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    llenarMarcas(sel.closest('.cfg-modal'), null);
                });
            });

            document.querySelectorAll('[data-modal-abrir]').forEach(function (trigger) {
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();

                    var modal = document.getElementById(trigger.dataset.modalAbrir);
                    if (!modal) return;

                    cerrarMenus();

                    var form = modal.querySelector('[data-form]');

                    if (trigger.dataset.url) form.action = trigger.dataset.url;

                    var valores = {};
                    try { valores = JSON.parse(trigger.dataset.valores || '{}'); } catch (err) { valores = {}; }

                    // Primero los campos normales; la marca se llena al final,
                    // cuando el subtipo ya quedo elegido.
                    Object.keys(valores).forEach(function (clave) {
                        if (clave === 'brand_id') return;

                        var destinoTexto = modal.querySelector('[data-texto="' + clave + '"]');
                        if (destinoTexto) { destinoTexto.textContent = valores[clave]; return; }

                        // Un checkbox comparte nombre con su hidden "0": se
                        // marca o desmarca en vez de asignarle valor.
                        var campos = form.querySelectorAll('[name="' + clave + '"]');
                        campos.forEach(function (campo) {
                            if (campo.type === 'checkbox') {
                                campo.checked = valores[clave] === true || valores[clave] === 1 || valores[clave] === '1';
                            } else if (campo.type !== 'hidden' || campos.length === 1) {
                                campo.value = valores[clave];
                            }
                        });
                    });

                    llenarMarcas(modal, valores.brand_id || null);

                    abrir(modal);

                    var primero = form.querySelector('input[type="text"], select');
                    if (primero) primero.focus();
                });
            });

            var btnCrear = document.querySelector('[data-cat-crear]');
            if (btnCrear) {
                btnCrear.addEventListener('click', function (e) {
                    e.preventDefault();
                    var input = document.getElementById('catCrearNombre');
                    input.value = '';
                    abrir(mCrear);
                    input.focus();
                });
            }

            document.querySelectorAll('[data-cat-editar]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    cerrarMenus();
                    var form = mEditar.querySelector('[data-form]');
                    form.action = a.dataset.url;
                    form.querySelector('[data-url-field]').value = a.dataset.url;
                    var input = document.getElementById('catEditarNombre');
                    input.value = a.dataset.nombre || '';
                    abrir(mEditar);
                    input.focus();
                    input.select();
                });
            });

            document.querySelectorAll('[data-cat-eliminar]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    cerrarMenus();
                    var form = mEliminar.querySelector('[data-form]');
                    form.action = a.dataset.url;
                    mEliminar.querySelector('[data-nombre]').textContent = a.dataset.nombre || '—';
                    abrir(mEliminar);
                });
            });

            // Si la validacion fallo, se vuelve a abrir el modal donde ocurrio.
            var reabrir = document.getElementById('cfgReabrir');
            if (reabrir) {
                if (reabrir.dataset.modal === 'crear') {
                    abrir(mCrear);
                    document.getElementById('catCrearNombre').focus();
                } else if (reabrir.dataset.modal === 'editar' && reabrir.dataset.url) {
                    var formE = mEditar.querySelector('[data-form]');
                    formE.action = reabrir.dataset.url;
                    formE.querySelector('[data-url-field]').value = reabrir.dataset.url;
                    var i = document.getElementById('catEditarNombre');
                    i.value = @json(old('name'));
                    abrir(mEditar);
                    i.focus();
                }
            }
        })();
    </script>

    <script>
        (function () {
            // ---- Buscador de categorías ----
            var catBtn = document.getElementById('catalogSearchBtn');
            var catWrap = document.getElementById('catalogSearchWrap');
            var catInput = document.getElementById('catalogSearchInput');
            var catList = document.getElementById('categoryList');
            var catNoResult = document.getElementById('catalogNoResult');
            if (catBtn && catWrap && catInput) {
                var catItems = catList ? catList.querySelectorAll('.category-item') : [];
                catBtn.addEventListener('click', function () {
                    var open = catWrap.classList.toggle('open');
                    catBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open) { catInput.focus(); } else { catInput.value = ''; filterCats(''); }
                });
                function filterCats(q) {
                    q = q.trim().toLowerCase();
                    var visible = 0;
                    catItems.forEach(function (it) {
                        var match = it.getAttribute('data-search').indexOf(q) !== -1;
                        it.style.display = match ? '' : 'none';
                        if (match) visible++;
                    });
                    if (catNoResult) catNoResult.style.display = visible === 0 ? 'block' : 'none';
                }
                catInput.addEventListener('input', function () { filterCats(this.value); });
            }

            // ---- Menú de tres puntos (acciones de categoría) ----
            var menus = document.querySelectorAll('.congress-menu');
            function posicionarMenu(menu) {
                var trigger = menu.querySelector('.congress-menu-trigger');
                var dropdown = menu.querySelector('.congress-menu-dropdown');
                var rect = trigger.getBoundingClientRect();
                var altura = dropdown.getBoundingClientRect().height;
                var top = rect.bottom + 4;
                if (top + altura > window.innerHeight && rect.top - altura - 4 >= 0) {
                    top = rect.top - altura - 4;
                }
                menu.style.setProperty('--menu-top', top + 'px');
                menu.style.setProperty('--menu-right', (window.innerWidth - rect.right) + 'px');
            }
            menus.forEach(function (menu) {
                var trigger = menu.querySelector('.congress-menu-trigger');
                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    // Cerrar otros menús abiertos
                    menus.forEach(function (m) {
                        if (m !== menu) {
                            m.classList.remove('open');
                            m.classList.remove('open-up');
                            m.querySelector('.congress-menu-trigger').setAttribute('aria-expanded', 'false');
                        }
                    });
                    // Posición fija para menús dentro de listas con scroll propio,
                    // que si no los recortarían.
                    var open = !menu.classList.contains('open');
                    menu.classList.toggle('open', open);
                    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open && menu.closest('.eq-list')) {
                        posicionarMenu(menu);
                    } else if (open && menu.closest('.category-list')) {
                        var rect = trigger.getBoundingClientRect();
                        var dropdown = menu.querySelector('.congress-menu-dropdown');
                        var altura = dropdown.getBoundingClientRect().height;
                        var top = rect.bottom + 4;
                        if (top + altura > window.innerHeight && rect.top - altura - 4 >= 0) {
                            top = rect.top - altura - 4;
                        }
                        menu.style.setProperty('--menu-top', top + 'px');
                        menu.style.setProperty('--menu-right', (window.innerWidth - rect.right) + 'px');
                    }
                });
            });
            window.addEventListener('scroll', function () {
                menus.forEach(function (menu) {
                    if (menu.classList.contains('open') && menu.closest('.eq-list')) posicionarMenu(menu);
                });
            }, true);
            // Cerrar menú al hacer clic fuera
            document.addEventListener('click', function () {
                menus.forEach(function (m) {
                    m.classList.remove('open');
                    m.classList.remove('open-up');
                    m.querySelector('.congress-menu-trigger').setAttribute('aria-expanded', 'false');
                });
            });
            // Evitar que el clic dentro del menú lo cierre inmediatamente
            document.querySelectorAll('.congress-menu-dropdown').forEach(function (dd) {
                dd.addEventListener('click', function (e) { e.stopPropagation(); });
            });
        })();
    </script>

    <script>
        /* Select con buscador (.ob-select).
           El <select> original se queda en la página, oculto, para que el
           formulario lo envíe y los scripts que lo llenan sigan igual: aquí
           solo se dibuja encima. Se repinta cuando cambian sus opciones, su
           valor (también si se asigna por código) o si se desactiva. */
        (function () {
            var VALOR = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            var normal = function (t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim(); };
            var abierto = null;
            var folio = 0;

            function el(tag, clase, texto) {
                var n = document.createElement(tag);
                if (clase) n.className = clase;
                if (texto != null) n.textContent = texto;
                return n;
            }

            function crear(sel) {
                if (sel.dataset.obSelectListo) return;
                sel.dataset.obSelectListo = '1';
                folio++;

                var wrap = el('div', 'ob-select');
                sel.parentNode.insertBefore(wrap, sel);
                wrap.appendChild(sel);
                sel.tabIndex = -1;
                sel.setAttribute('aria-hidden', 'true');

                var btn = el('button', 'ob-select-btn');
                btn.type = 'button';
                btn.setAttribute('aria-haspopup', 'listbox');
                btn.setAttribute('aria-expanded', 'false');
                var txt = el('span', 'ob-select-txt');
                btn.appendChild(txt);

                var label = sel.id ? document.querySelector('label[for="' + sel.id + '"]') : null;
                if (label) {
                    if (!label.id) label.id = 'obsel-l' + folio;
                    txt.id = 'obsel-t' + folio;
                    btn.setAttribute('aria-labelledby', label.id + ' ' + txt.id);
                }

                var panel = el('div', 'ob-select-panel');
                panel.hidden = true;
                var buscar = el('input', 'ob-select-buscar');
                buscar.type = 'search';
                buscar.placeholder = 'Buscar…';
                buscar.autocomplete = 'off';
                buscar.setAttribute('aria-label', 'Buscar opción');
                var lista = el('div', 'ob-select-lista');
                lista.setAttribute('role', 'listbox');
                lista.id = 'obsel-p' + folio;
                btn.setAttribute('aria-controls', lista.id);
                panel.append(buscar, lista);
                wrap.append(btn, panel);

                var c = { sel: sel, wrap: wrap, btn: btn, txt: txt, panel: panel, buscar: buscar, lista: lista,
                          items: [], visibles: [], pos: -1 };

                c.pintar = function () {
                    var op = sel.options[sel.selectedIndex];
                    txt.textContent = op ? op.textContent.trim() : '';
                    wrap.classList.toggle('vacio', !sel.value);
                    btn.disabled = sel.disabled;
                    if (sel.value) wrap.classList.remove('invalido');
                    if (abierto === c && sel.disabled) cerrar(false);
                };

                // Un "sel.value = x" desde otro script no dispara eventos.
                Object.defineProperty(sel, 'value', {
                    configurable: true,
                    get: function () { return VALOR.get.call(this); },
                    set: function (v) { VALOR.set.call(this, v); c.pintar(); },
                });
                new MutationObserver(c.pintar).observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
                sel.addEventListener('change', c.pintar);
                sel.addEventListener('focus', function () { btn.focus(); });
                sel.addEventListener('invalid', function () { wrap.classList.add('invalido'); });

                btn.addEventListener('click', function () { abierto === c ? cerrar(true) : abrir(c); });
                btn.addEventListener('keydown', function (e) {
                    if (abierto === c) { teclas(c, e); return; }
                    if (['ArrowDown', 'ArrowUp', 'Enter', ' '].indexOf(e.key) !== -1) {
                        e.preventDefault();
                        abrir(c);
                    } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                        abrir(c);
                        if (!buscar.hidden) { buscar.value = e.key; filtrar(c); e.preventDefault(); }
                    }
                });
                buscar.addEventListener('input', function () { filtrar(c); });
                buscar.addEventListener('keydown', function (e) { teclas(c, e); });
                // Que el clic en la lista no le quite el foco al buscador.
                lista.addEventListener('mousedown', function (e) { e.preventDefault(); });
                lista.addEventListener('click', function (e) {
                    var op = e.target.closest('.ob-select-op');
                    if (op && op.getAttribute('aria-disabled') !== 'true') elegir(c, +op.dataset.i);
                });
                lista.addEventListener('mousemove', function (e) {
                    var op = e.target.closest('.ob-select-op');
                    if (!op) return;
                    var pos = c.visibles.findIndex(function (it) { return it.el === op; });
                    if (pos !== c.pos) marcar(c, pos, false);
                });

                c.pintar();
            }

            function construir(c) {
                c.lista.replaceChildren();
                c.items = [];
                var agregar = function (o, grupo) {
                    if (o.hidden) return;
                    var op = el('div', 'ob-select-op' + (o.value === '' ? ' todos' : ''), o.textContent.trim());
                    op.setAttribute('role', 'option');
                    op.id = c.lista.id + '-' + o.index;
                    op.dataset.i = o.index;
                    op.setAttribute('aria-selected', o.index === c.sel.selectedIndex ? 'true' : 'false');
                    if (o.disabled) op.setAttribute('aria-disabled', 'true');
                    c.lista.appendChild(op);
                    c.items.push({ el: op, grupo: grupo, texto: normal(op.textContent), off: o.disabled });
                };
                Array.from(c.sel.children).forEach(function (n) {
                    if (n.tagName === 'OPTGROUP') {
                        var g = el('div', 'ob-select-grupo', n.label);
                        c.lista.appendChild(g);
                        Array.from(n.children).forEach(function (o) { agregar(o, g); });
                    } else if (n.tagName === 'OPTION') {
                        agregar(n, null);
                    }
                });
                c.nada = el('div', 'ob-select-nada', 'Sin coincidencias');
                c.nada.hidden = true;
                c.lista.appendChild(c.nada);
                c.buscar.hidden = c.items.length < 8;
            }

            function filtrar(c) {
                var q = normal(c.buscar.value);
                var grupos = new Set();
                c.visibles = [];
                c.items.forEach(function (it) {
                    var ok = !q || it.texto.indexOf(q) !== -1;
                    it.el.hidden = !ok;
                    if (ok) { c.visibles.push(it); if (it.grupo) grupos.add(it.grupo); }
                });
                c.lista.querySelectorAll('.ob-select-grupo').forEach(function (g) { g.hidden = !grupos.has(g); });
                c.nada.hidden = c.visibles.length > 0;
                var pos = q
                    ? c.visibles.findIndex(function (it) { return !it.off; })
                    : c.visibles.findIndex(function (it) { return it.el.getAttribute('aria-selected') === 'true'; });
                marcar(c, pos, true);
            }

            function marcar(c, pos, desplazar) {
                c.items.forEach(function (it) { it.el.classList.remove('marcada'); });
                c.pos = pos;
                var it = c.visibles[pos];
                var activo = c.buscar.hidden ? c.btn : c.buscar;
                if (it) {
                    it.el.classList.add('marcada');
                    activo.setAttribute('aria-activedescendant', it.el.id);
                    if (desplazar) it.el.scrollIntoView({ block: 'nearest' });
                } else {
                    activo.removeAttribute('aria-activedescendant');
                }
            }

            function mover(c, paso) {
                var n = c.visibles.length;
                if (!n) return;
                var p = c.pos;
                for (var k = 0; k < n; k++) {
                    p = (p + paso + n) % n;
                    if (!c.visibles[p].off) break;
                }
                marcar(c, p, true);
            }

            function teclas(c, e) {
                if (e.key === 'ArrowDown') { e.preventDefault(); mover(c, 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); mover(c, -1); }
                else if (e.key === 'Home' && c.buscar.hidden) { e.preventDefault(); c.pos = -1; mover(c, 1); }
                else if (e.key === 'End' && c.buscar.hidden) { e.preventDefault(); c.pos = 0; mover(c, -1); }
                else if (e.key === 'Enter' || (e.key === ' ' && c.buscar.hidden)) {
                    e.preventDefault();
                    var it = c.visibles[c.pos];
                    if (it && !it.off) elegir(c, +it.el.dataset.i);
                }
                // Esc cierra solo la lista, no el modal que la contiene.
                else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrar(true); }
                else if (e.key === 'Tab') { cerrar(false); }
            }

            function elegir(c, indice) {
                var cambio = c.sel.selectedIndex !== indice;
                c.sel.selectedIndex = indice;
                c.pintar();
                cerrar(true);
                if (cambio) c.sel.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function posicionar(c) {
                var r = c.btn.getBoundingClientRect();
                var ancho = Math.max(r.width, 220);
                var abajo = window.innerHeight - r.bottom - 12;
                var arriba = r.top - 12;
                var alto = Math.min(c.panel.scrollHeight, 340);
                var p = c.panel.style;
                p.width = ancho + 'px';
                p.left = Math.max(8, Math.min(r.left, window.innerWidth - ancho - 8)) + 'px';
                if (abajo < alto && arriba > abajo) {
                    p.top = 'auto';
                    p.bottom = (window.innerHeight - r.top + 6) + 'px';
                    p.maxHeight = Math.min(340, arriba) + 'px';
                } else {
                    p.bottom = 'auto';
                    p.top = (r.bottom + 6) + 'px';
                    p.maxHeight = Math.min(340, abajo) + 'px';
                }
            }

            function abrir(c) {
                if (c.sel.disabled) return;
                if (abierto) cerrar(false);
                abierto = c;
                construir(c);
                c.buscar.value = '';
                c.panel.hidden = false;
                c.wrap.classList.add('abierto');
                c.btn.setAttribute('aria-expanded', 'true');
                posicionar(c);
                filtrar(c);
                if (!c.buscar.hidden) c.buscar.focus();
            }

            function cerrar(regresarFoco) {
                var c = abierto;
                if (!c) return;
                abierto = null;
                c.panel.hidden = true;
                c.wrap.classList.remove('abierto');
                c.btn.setAttribute('aria-expanded', 'false');
                c.btn.removeAttribute('aria-activedescendant');
                if (regresarFoco) c.btn.focus();
            }

            document.addEventListener('mousedown', function (e) {
                if (abierto && !abierto.wrap.contains(e.target)) cerrar(false);
            });
            window.addEventListener('scroll', function (e) {
                if (abierto && !abierto.panel.contains(e.target)) posicionar(abierto);
            }, true);
            window.addEventListener('resize', function () { cerrar(false); });
            // "close" no burbujea, pero sí pasa por la fase de captura.
            document.addEventListener('close', function () { cerrar(false); }, true);

            document.querySelectorAll('.eq-toolbar select, .cfg-modal-body select').forEach(crear);
        })();
    </script>
@endsection
