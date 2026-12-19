{{--
    Formulario compartido de documento comercial (cotización / venta).
    Variables esperadas:
      $accion      URL del form (store/update)
      $metodo      'POST' | 'PUT'
      $initial     array de estado inicial (cliente, items, pagos, fichas, montos...)
      $rClientes   URL endpoint buscar clientes
      $rProductos  URL endpoint buscar productos
      $rFichas     URL endpoint buscar fichas
      $backRoute   URL del botón "Regresar"
      $titulo      título del header
      $subtitulo   subtítulo del header
      $textoGuardar (opcional) texto del botón guardar
--}}
@php
    $textoGuardar = $textoGuardar ?? 'Guardar';
    $avisosStock = $avisosStock ?? [];
    // La cotización no aparta ni entrega piezas: ahí no se muestra el stock
    // ni se eligen números de serie (eso se decide al hacer la venta).
    $mostrarStock = $mostrarStock ?? true;
    $columnas = $mostrarStock ? 10 : 9;
    $ventaDiseno = $ventaDiseno ?? false;
    // Palabra del documento para los textos del diseño ("de la venta" / "de la cotización").
    $nombreDoc = $nombreDoc ?? 'venta';
@endphp

<div class="{{ $ventaDiseno ? 'venta-form' : '' }}">

{{-- Cabecera estandar del sistema. El guardado vive al pie del formulario. --}}
<x-ui.page-header :title="$titulo" :subtitle="$subtitulo" :back="$backRoute">
    <x-slot:icon>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
    </x-slot:icon>
</x-ui.page-header>

@if ($errors->any())
    <div class="erp-card pad" style="margin-bottom:20px; border-color:var(--danger); background:var(--danger-soft);">
        <b style="color:var(--danger);">Revisa los siguientes puntos:</b>
        <ul style="margin:8px 0 0; padding-left:18px; color:var(--danger); font-size:13px;">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

@if (! empty($avisosStock))
    <div class="erp-card pad" style="margin-bottom:20px; border-color:#d97706; background:rgba(217,119,6,.1);">
        <b style="color:#d97706;">Ojo con el stock: no hay suficiente inventario para esta venta</b>
        <ul style="margin:8px 0 0; padding-left:18px; color:#d97706; font-size:13px;">
            @foreach ($avisosStock as $aviso)<li>{{ $aviso }}</li>@endforeach
        </ul>
    </div>
@endif

<form id="cotForm" method="POST" action="{{ $accion }}">
    @csrf
    @if ($metodo === 'PUT') @method('PUT') @endif
    <div id="hiddenInputs"></div>

    <div class="cot-grid">
        {{-- ===================== Columna izquierda ===================== --}}
        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="venta-data-card">
            <div class="cot-panel">
                <div class="cot-panel-head cot-blue"><span class="venta-panel-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3"/><path d="M5 20c.8-3.3 3.1-5 7-5s6.2 1.7 7 5"/></svg></span><span>Datos de la {{ $nombreDoc }}<small>Información del cliente y detalles</small></span></div>
                <div class="cot-panel-body">
                    <div style="position:relative;">
                        <div class="cot-cli-cab">
                            <label class="cot-lbl venta-field-label" for="clienteSearch">Cliente <b>*</b></label>
                            @can('clientes.crear')
                                <button type="button" class="cot-cli-nuevo" id="clienteNuevoBtn">+ Nuevo cliente</button>
                            @endcan
                        </div>
                        <div class="venta-input-with-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3"/><path d="M5 20c.8-3.3 3.1-5 7-5s6.2 1.7 7 5"/></svg><input type="text" id="clienteSearch" class="cot-input" placeholder="Buscar cliente..." autocomplete="off"></div>
                        <div id="clienteResults" class="cot-ac"></div>
                    </div>
                    <div id="clienteSelected" style="display:none; margin-top:10px;" class="cot-chip-box"></div>
                </div>
            </div>

            <div class="cot-panel">
                <div class="cot-panel-head" aria-hidden="true"></div>
                <div class="cot-panel-body">
                    {{-- Si el cliente se conoció en un congreso, se toma solo y el
                         selector queda escondido tras "Cambiar". --}}
                    <div class="cot-congreso-resumen" id="congresoResumen" hidden>
                        <span>Congreso <b id="congresoNombre"></b></span>
                        <button type="button" class="cot-link" id="congresoCambiar">Cambiar</button>
                    </div>
                    <div id="congresoCampo">
                        <label class="cot-lbl venta-field-label">Congreso</label>
                        <div class="venta-input-with-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v14H4z"/><path d="M8 3v4M16 3v4M4 9h16M8 13h2M14 13h2M8 16h2"/></svg><select id="congreso_id" class="cot-input">
                            <option value="">Sin congreso</option>
                            @foreach ($congresos as $congresoOpcion)
                                <option value="{{ $congresoOpcion->id }}">{{ $congresoOpcion->nombre }}</option>
                            @endforeach
                        </select></div>
                        <p class="cot-hint" id="congresoHint">Déjalo en «Sin congreso» si no se levantó en uno; entonces no aparece en el PDF.</p>
                    </div>

                    <label class="cot-lbl" style="margin-top:14px;">Garantía del equipo</label>
                    <div class="venta-input-with-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg><select id="garantia_meses" class="cot-input">
                        @foreach (\App\Models\Venta::GARANTIAS as $meses)
                            <option value="{{ $meses }}">{{ $meses > 0 ? $meses.' meses' : 'Sin garantía' }}</option>
                        @endforeach
                    </select></div>
                    <p class="cot-hint">Se imprime en la carta garantía que se entrega con el equipo. Con «Sin garantía» no se genera la carta y el contrato lo indica.</p>

                    <label class="cot-lbl venta-field-label" style="margin-top:14px;">Nota al cliente</label>
                    <div class="venta-input-with-icon venta-textarea-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v11a2 2 0 0 1-2 2H9l-5 3V5Z"/><path d="M8 10h8M8 13h5"/></svg><textarea id="nota_cliente" class="cot-input" rows="3" placeholder="Opcional..." style="resize:vertical;"></textarea></div>
                </div>
            </div>
            </div>

            <div class="cot-panel venta-ficha-panel">
                <div class="cot-panel-head"><span class="venta-panel-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h9l3 3v15H6z"/><path d="M15 3v4h4M9 12h6M9 16h6"/></svg></span><span>Ficha técnica<small>Anexa la ficha técnica del equipo (PDF)</small></span></div>
                <div class="cot-panel-body">
                    <div class="ficha-dropzone">
                        <img class="ficha-upload-icon" src="{{ asset('images/ventas/ficha-nube-subida.png') }}" alt="">
                        <strong>Busca y anexa la ficha técnica aquí</strong>
                        <span>Selecciona una ficha disponible para el PDF</span>
                        <div class="ficha-search-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                            <input type="text" id="fichaSearch" class="cot-input" placeholder="Buscar ficha para anexar al PDF..." autocomplete="off">
                        </div>
                        <div id="fichaResults" class="cot-ac"></div>
                    </div>
                    <div id="fichasSelected" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:10px;"></div>
                </div>
            </div>
        </div>

        {{-- ===================== Columna derecha ===================== --}}
        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="cot-panel venta-products-panel">
                <div class="cot-panel-head" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span class="venta-panel-title"><span class="venta-panel-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg></span>Productos</span>
                    <span style="font-size:12px; color:var(--muted); font-weight:500;">Marca <b style="color:var(--green);">Regalo</b> para excluir del total.</span>
                </div>
                <div class="cot-panel-body" style="padding-bottom:6px;">
                    @isset($filtrosProductos)
                        {{-- Catálogo en una fila de selectores compactos (como en
                             Inventario): el texto del label se queda para los
                             lectores de pantalla, la opción ya dice qué es. --}}
                        <div class="cot-filtros">
                            <label><svg class="filtro-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 4-8 4-8-4 8-4Z"/><path d="m4 12 8 4 8-4M4 17l8 4 8-4"/></svg>Tipo de equipo
                                <select id="prodFilterType"><option value="">Todos los tipos</option></select>
                            </label>
                            <label><svg class="filtro-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m20 13-7 7-9-9V4h7l9 9Z"/><circle cx="8" cy="8" r="1.2"/></svg>Subtipo
                                <select id="prodFilterSubtype"><option value="">Todos los subtipos</option></select>
                            </label>
                            <label><svg class="filtro-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m20 13-7 7-9-9V4h7l9 9Z"/><circle cx="8" cy="8" r="1.2"/></svg>Marca
                                <select id="prodFilterBrand"><option value="">Todas las marcas</option></select>
                            </label>
                            <label><svg class="filtro-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg>Modelo
                                <select id="prodFilterModel"><option value="">Todos los modelos</option></select>
                            </label>
                            <button type="button" id="prodFilterClear" class="cot-filtros-x" title="Limpiar filtros" aria-label="Limpiar filtros">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 3H2l8 9.46V19l4 2v-8.54"/><line x1="16" y1="5" x2="22" y2="11"/><line x1="22" y1="5" x2="16" y2="11"/></svg>
                            </button>
                        </div>
                    @endisset
                    <div style="position:relative;">
                        <svg style="position:absolute; left:13px; top:50%; transform:translateY(-50%); width:17px; height:17px; color:var(--muted); pointer-events:none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="prodSearch" class="cot-input" placeholder="Buscar producto o paquete para agregar..." autocomplete="off" style="padding-left:40px;">
                        <div id="prodResults" class="cot-ac"></div>
                    </div>
                </div>
                <div class="cot-panel-body" style="overflow-x:auto; padding-top:6px;">
                    <table class="cot-table">
                        <thead>
                            <tr>
                                <th>Imagen</th><th>Equipo</th><th>Modelo</th><th>Marca</th>
                                @if ($mostrarStock)<th>Stock</th>@endif<th>Cantidad</th><th>Subtotal</th><th>Sobreprecio</th><th>Regalo</th><th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            <tr id="itemsEmpty"><td colspan="{{ $columnas }}"><div class="venta-empty-products"><img src="{{ asset('images/ventas/ventas-sin-productos.png') }}" alt=""><strong>Aún no hay productos agregados</strong><span>Busca y selecciona productos para añadirlos a la {{ $nombreDoc }}.</span></div></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="cot-panel venta-summary-panel">
                <div class="cot-panel-head">
                    <span class="venta-panel-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg></span>
                    <span>Resumen del contrato<small>Totales, descuentos y forma de pago</small></span>
                </div>
                <div class="cot-panel-body">
                    <div class="cot-totes">
                        <div class="cot-tote-row">
                            <label><svg class="cot-row-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h11v10H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>Envío</label>
                            <input type="text" id="envio" class="cot-input cot-num" inputmode="decimal" value="" placeholder="0">
                        </div>
                        <div class="cot-tote-row">
                            <label><svg class="cot-row-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 12 9-9 9 9-9 9-9-9Z"/><path d="m8 8 8 8M16 8l-8 8"/></svg>Descuento</label>
                            <div style="display:flex; gap:8px;">
                                <select id="descuento_tipo" class="cot-input" style="max-width:130px;">
                                    <option value="porcentaje">%</option>
                                    <option value="monto">$ monto</option>
                                </select>
                                <input type="text" id="descuento_valor" class="cot-input cot-num" inputmode="decimal" value="" placeholder="0">
                            </div>
                        </div>
                        {{-- Cupón de promoción: aquí solo se escribe el código; el descuento lo calcula el servidor. --}}
                        <div class="cot-tote-row">
                            <label for="cupon_codigo"><svg class="cot-row-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7a3 3 0 0 0 0 6v4h16v-4a3 3 0 0 0 0-6V3H4v4Z"/><path d="M9 7h6M9 11h6"/></svg>Cupón</label>
                            <div style="display:flex; gap:8px;">
                                <input type="text" id="cupon_codigo" class="cot-input" placeholder="Código de promoción" autocomplete="off" style="text-transform:uppercase;">
                                <button type="button" class="btn btn--ghost" id="cuponAplicar" style="white-space:nowrap;">Aplicar</button>
                            </div>
                            <div id="cuponMsg" style="font-size:12px; margin-top:4px; color:var(--muted);"></div>
                        </div>
                        <label class="cot-iva-toggle" style="display:flex; align-items:center; gap:8px; margin:6px 0;">
                            <input type="checkbox" id="aplica_iva"> Aplicar IVA (16%)
                        </label>
                        <div class="cot-summary-card">
                            <div class="cot-line"><span>Subtotal</span><b id="tSubtotal">$0.00</b></div>
                            <div class="cot-line"><span>Descuento</span><b id="tDescuento">-$0.00</b></div>
                            <div class="cot-line" id="tCuponLinea" style="display:none; color:var(--green, #15803d);"><span>Cupón <span id="tCuponCodigo"></span></span><b id="tCupon">-$0.00</b></div>
                            <div class="cot-line"><span>Envío</span><b id="tEnvio">$0.00</b></div>
                            <div class="cot-line"><span>IVA</span><b id="tIva">$0.00</b></div>
                            <div class="cot-line cot-line-strong"><span>Total</span><b id="tTotal">$0.00</b></div>
                        </div>

                        {{-- Qué equipo entrega el cliente a cuenta, cada uno con su
                             valor: la suma se resta del total para el contrato.
                             Sale en la cotización, la venta, el PDF y el contrato. --}}
                        @php $sugCuenta = \App\Support\EquiposACuenta::sugerencias(); @endphp
                        <div class="cot-cuenta">
                            <div class="cot-cuenta-head">
                                <span>Equipo a cuenta</span>
                                <button type="button" class="btn btn--ghost cot-cuenta-add" id="cuentaAgregar">+ Agregar equipo</button>
                            </div>
                            <div id="cuentaLista"></div>
                        </div>

                        <div class="cot-line" id="tCuentaLinea" style="display:none;"><span>Valor a cuenta</span><b id="tCuenta">-$0.00</b></div>
                        <div class="cot-line cot-line-strong"><span>Total del contrato</span><b id="tContrato">$0.00</b></div>
                        @foreach (['tipo', 'subtipo', 'marca', 'modelo'] as $campo)
                            <datalist id="dlCuenta-{{ $campo }}">
                                @foreach ($sugCuenta[$campo] as $v)<option value="{{ $v }}"></option>@endforeach
                            </datalist>
                        @endforeach
                    </div>
                    <div class="cot-panel venta-payment-panel">
                        <div class="cot-panel-head"><span class="venta-panel-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg></span><span>Forma de pago</span></div>
                        <div class="cot-panel-body">
                            <input type="hidden" id="modalidad" value="contado">
                            <div class="cot-seg" role="tablist">
                                <button type="button" class="cot-seg-btn" data-mod="contado">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                    De contado
                                </button>
                                <button type="button" class="cot-seg-btn" data-mod="financiamiento">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="6" y1="15" x2="10" y2="15"/></svg>
                                    En pagos
                                </button>
                            </div>
                            <div id="pagosBlock" style="display:none; margin-top:16px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pie de acciones: acompana el scroll y queda siempre a la mano. --}}
    <div class="page-foot">
        <a href="{{ $backRoute }}" class="btn btn--ghost">Cancelar</a>
        <button type="submit" form="cotForm" class="btn">{{ $textoGuardar }}</button>
    </div>
</form>

@can('clientes.crear')
    {{-- Alta rápida de cliente sin salir de la cotización / venta. --}}
    <dialog class="cot-nc" id="ncDlg" aria-labelledby="ncTitulo" data-live="off">
        <form method="dialog" class="cot-nc-in" id="ncForm" novalidate>
            <h3 id="ncTitulo">Nuevo cliente</h3>
            <p class="cot-hint" style="margin:0;">Queda en el directorio de clientes y se elige para esta {{ $nombreDoc }}.</p>
            <div class="cot-nc-grid">
                <label>Nombre *<input class="cot-input" type="text" name="nombre" required maxlength="255" autocomplete="off"></label>
                <label>Apellido *<input class="cot-input" type="text" name="apellido" required maxlength="255" autocomplete="off"></label>
                <label>Teléfono * <small>(10 dígitos)</small><input class="cot-input" type="tel" name="telefono" required inputmode="numeric" maxlength="14" autocomplete="off"></label>
                <label>Correo<input class="cot-input" type="email" name="gmail" maxlength="255" autocomplete="off"></label>
                <label class="ancho">Dirección * <small>(aunque sea ciudad y estado)</small><input class="cot-input" type="text" name="direccion" required maxlength="255" autocomplete="off"></label>
            </div>
            <p class="cot-hint" id="ncCongreso" hidden></p>
            <div class="cot-nc-error" id="ncError" hidden></div>
            <div class="cot-nc-acc">
                <button type="button" class="btn btn--ghost" id="ncCancelar">Cancelar</button>
                <button type="submit" class="btn" id="ncGuardar" value="guardar">Guardar y usar</button>
            </div>
        </form>
    </dialog>
@endcan

{{-- Cierra el contenedor que se abre siempre arriba (con o sin diseño de venta). --}}
</div>

<style>
    .cot-grid { display:grid; grid-template-columns:360px minmax(0,1fr); gap:18px; align-items:start; }
    .cot-grid > div { min-width:0; }
    @media (max-width:1100px){ .cot-grid { grid-template-columns:1fr; } }
    .cot-panel { border:1px solid var(--border); border-radius:14px; background:var(--surface); }
    .cot-panel-head { padding:18px 20px 2px; font-weight:600; color:var(--text); font-size:14px; letter-spacing:-.01em; }
    .cot-blue { color:var(--text); }
    .cot-panel-body { padding:13px 20px 20px; }
    .cot-input { width:100%; padding:11px 12px; border:1px solid var(--border); border-radius:9px; font-size:15px;
                 background:var(--surface); color:var(--text); outline:none; font-family:inherit; }
    .cot-input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(0,122,255,.15); }
    .cot-num { text-align:right; max-width:160px; }
    .cot-lbl { display:block; font-size:12px; font-weight:600; color:var(--muted); margin-bottom:5px; }
    .cot-hint { margin:7px 0 0; font-size:11.5px; color:var(--muted); line-height:1.45; }
    .cot-ac { position:absolute; top:calc(100% + 4px); left:0; right:0; background:var(--surface); border:1px solid var(--border);
              border-radius:12px; box-shadow:0 12px 32px rgba(17,24,39,.14); z-index:50; max-height:280px; overflow-y:auto; display:none; }
    .cot-ac.open { display:block; }
    .cot-ac-item { padding:10px 12px; cursor:pointer; border-bottom:1px solid var(--border); font-size:14px; }
    .cot-ac-item:last-child { border-bottom:none; }
    .cot-ac-item:hover { background:var(--surface-2); }
    .cot-ac-item small { display:block; color:var(--muted); font-size:12px; }
    .cot-ac-item.cot-ac-nota { cursor:default; color:var(--muted); font-size:12.5px; text-align:center; }
    .cot-ac-item.cot-ac-nota:hover { background:none; }
    .cot-ac-item.cot-ac-alta { color:var(--primary); font-weight:600; position:sticky; bottom:0; background:var(--surface); border-top:1px solid var(--border); }
    #clienteResults { max-height:360px; }
    .cot-cli-cab { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .cot-cli-nuevo { border:0; background:none; color:var(--primary); font:inherit; font-size:13px; font-weight:600; cursor:pointer; padding:0 0 5px; }
    .cot-cli-nuevo:hover { text-decoration:underline; }
    .cot-nc { border:0; border-radius:16px; padding:0; width:min(560px, calc(100vw - 32px)); background:var(--surface); color:var(--text); box-shadow:0 24px 60px rgba(17,24,39,.25); }
    .cot-nc::backdrop { background:rgba(17,24,39,.45); }
    .cot-nc-in { padding:22px; display:grid; gap:12px; }
    .cot-nc-in h3 { margin:0; font-size:18px; }
    .cot-nc-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; align-items:end; }
    .cot-nc-grid label { display:grid; gap:5px; font-size:12.5px; font-weight:600; color:var(--muted); }
    .cot-nc-grid label small { font-weight:400; }
    .cot-nc-grid .ancho { grid-column:1 / -1; }
    .cot-nc-error { background:rgba(220,38,38,.08); color:var(--danger, #dc2626); border-radius:10px; padding:10px 12px; font-size:13px; }
    .cot-nc-error button { margin-top:8px; border:1px solid currentColor; background:none; color:inherit; border-radius:8px; padding:5px 10px; cursor:pointer; font:inherit; }
    .cot-nc-acc { display:flex; justify-content:flex-end; gap:8px; }
    @media (max-width:560px) { .cot-nc-grid { grid-template-columns:1fr; } }
    .cot-chip-box { border:1px solid var(--border); border-radius:12px; padding:12px; background:var(--surface-2); }
    .cot-chip { display:inline-flex; align-items:center; gap:8px; background:var(--primary-soft); color:var(--primary);
                padding:6px 10px; border-radius:999px; font-size:13px; font-weight:600; }
    .cot-chip button { background:none; border:none; color:inherit; cursor:pointer; font-size:15px; line-height:1; padding:0; }
    .cot-table { width:100%; border-collapse:collapse; font-size:13px; color:var(--text); }
    .cot-table th { text-align:left; padding:10px 8px; color:var(--muted); font-size:11px; text-transform:uppercase; letter-spacing:.04em; border-bottom:1px solid var(--border); white-space:nowrap; }
    .cot-table td { padding:10px 8px; border-bottom:1px solid var(--border); vertical-align:middle; }
    .cot-table .cot-cell-num { width:70px; padding:7px 8px; text-align:right; }
    .cot-paq-toggle { display:block; margin-top:4px; border:0; background:none; padding:0; color:var(--primary); font:inherit; font-size:12.5px; font-weight:500; cursor:pointer; }
    .cot-paq-fila td { background:var(--surface-2); font-size:13px; color:var(--muted); padding-top:8px !important; padding-bottom:8px !important; border-top:0 !important; }
    .cot-paq-fila td:nth-child(2) { color:var(--text); font-weight:500; }
    .cot-paq-fila td:first-child { position:relative; padding-left:26px !important; }
    .cot-paq-fila .cot-thumb { width:34px; height:34px; }
    .cot-paq-ramal { position:absolute; left:12px; top:0; bottom:0; border-left:2px solid var(--border); }
    .cot-paq-ramal::after { content:""; position:absolute; left:0; top:50%; width:8px; border-top:2px solid var(--border); }
    .cot-paq-fila.ultima .cot-paq-ramal { bottom:50%; }
    .cot-paq-cant { white-space:nowrap; color:var(--text) !important; }
    .cot-paq-nota { font-size:12px; font-style:italic; }
    .cot-thumb { width:40px; height:40px; border-radius:8px; object-fit:cover; border:1px solid var(--border); background:var(--surface-2); display:flex; align-items:center; justify-content:center; color:var(--muted); }

    /* Ficha del cliente elegido */
    .cli-cab { display:flex; align-items:flex-start; gap:10px; }
    .cli-cab b { font-size:14.5px; }
    .cli-cat { display:inline-block; margin-left:7px; padding:2px 8px; border-radius:999px;
               background:var(--surface); border:1px solid var(--border);
               color:var(--muted); font-size:11.5px; font-weight:600; vertical-align:middle; }
    .cli-baja { display:inline-block; margin-left:6px; padding:2px 8px; border-radius:999px;
                background:var(--danger-soft); color:var(--danger); font-size:11.5px; font-weight:700; }

    .cli-datos { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));
                 gap:8px 14px; margin-top:12px; }
    .cli-dato .e { display:block; color:var(--muted); font-size:11px; font-weight:700;
                   letter-spacing:.05em; text-transform:uppercase; }
    .cli-dato .v { display:block; margin-top:1px; font-size:13px; overflow-wrap:anywhere; }

    .cli-nota { margin:12px 0 0; padding:8px 11px; border-radius:8px; background:var(--surface);
                border:1px solid var(--border); color:var(--muted); font-size:12.5px; line-height:1.45; }

    .cli-historial { display:flex; flex-wrap:wrap; gap:14px; margin-top:12px; padding-top:10px;
                     border-top:1px solid var(--border); color:var(--muted); font-size:12.5px; }
    .cli-historial b { color:var(--text); }

    /* Que deba dinero es lo primero que hay que ver antes de venderle más. */
    .cli-debe { margin:10px 0 0; padding:9px 12px; border-radius:8px;
                background:var(--danger-soft); color:var(--danger); font-size:13px; font-weight:600; }
    .cli-alcorriente { margin:10px 0 0; color:var(--green); font-size:12.5px; font-weight:600; }

    /* Elegir cuáles piezas se entregan */
    .cot-congreso-resumen { display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:10px 12px; border:1px solid var(--border); border-radius:9px; font-size:14px; color:var(--muted); }
    .cot-congreso-resumen[hidden] { display:none; }
    .cot-congreso-resumen b { color:var(--text); margin-left:4px; }
    .cot-link { padding:0; border:0; background:none; color:var(--primary); font-family:inherit;
                font-size:12px; font-weight:600; cursor:pointer; text-decoration:underline; }
    .cot-serie-busca { position:relative; margin-bottom:10px; max-width:420px; }
    .cot-serie-busca svg { position:absolute; left:11px; top:50%; width:16px; height:16px; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
    .cot-serie-busca .cot-input { padding-left:34px; width:100%; }
    .cot-serie-nada { margin:8px 0 0; color:var(--danger); font-size:12.5px; }
    .cot-piezas { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:8px; }
    .cot-pieza { display:flex; align-items:center; gap:9px; padding:8px 11px; cursor:pointer;
                 border:1px solid var(--border); border-radius:9px; background:var(--surface);
                 transition:border-color .14s ease, background .14s ease; }
    .cot-pieza:hover { border-color:var(--muted); }
    .cot-pieza.puesta { border-color:var(--primary); background:var(--primary-soft); }
    .cot-pieza input { flex:none; width:15px; height:15px; margin:0; cursor:pointer; accent-color:var(--primary); }
    .cot-pieza .cod { font-family:ui-monospace, Consolas, monospace; font-size:12.5px; font-weight:700; }
    .cot-pieza .det { color:var(--muted); font-size:11.5px; }
    .cot-totes label { font-weight:600; }
    .cot-tote-row { display:flex; align-items:center; justify-content:space-between; gap:12px; margin:8px 0; }

    /* Equipo a cuenta */
    .cot-cuenta { margin-top:12px; padding-top:12px; border-top:1px dashed var(--border); }
    .cot-cuenta-head { display:flex; align-items:center; justify-content:space-between; gap:8px; font-size:13px; font-weight:600; }
    .cot-cuenta-add { padding:5px 10px !important; font-size:12.5px !important; }
    .cot-cuenta-vacio { margin:6px 0 0; font-size:12px; color:var(--muted); }
    .cot-cuenta-fila { position:relative; display:grid; grid-template-columns:1fr 1fr; gap:6px; margin-top:8px; padding:10px 34px 10px 10px;
                       border:1px solid var(--border); border-radius:10px; background:var(--surface-2, transparent); }
    .cot-cuenta-fila .cot-input { padding:8px 10px; font-size:13.5px; }
    .cot-cuenta-valor { position:relative; }
    .cot-cuenta-valor span { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:13px; pointer-events:none; }
    .cot-cuenta-valor .cot-input { padding-left:22px; text-align:right; }
    .cot-cuenta-quitar { position:absolute; top:8px; right:6px; width:24px; height:24px; border:0; border-radius:6px; cursor:pointer;
                         background:transparent; color:var(--muted); font-size:18px; line-height:1; }
    .cot-cuenta-quitar:hover { color:var(--danger, #dc2626); }
    @media (max-width:520px) { .cot-cuenta-fila { grid-template-columns:1fr; } }
    .cot-line { display:flex; justify-content:space-between; align-items:center; padding:7px 0; font-size:14px; color:var(--text); border-top:1px dashed var(--border); }
    .cot-line-strong { font-size:17px; font-weight:800; border-top:1px solid var(--border); margin-top:4px; padding-top:12px; }
    .cot-pay { border:1px solid var(--border); border-radius:14px; padding:14px; background:var(--surface); }
    .cot-pay-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
    .cot-pay-name { font-weight:700; font-size:15px; }
    .cot-pay-date { color:var(--muted); font-size:13px; margin-top:2px; }
    .cot-pay-amt { font-weight:800; font-size:16px; }
    .cot-pay-controls { display:flex; align-items:center; gap:10px; margin-top:12px; flex-wrap:wrap; }
    /* Filtros del catálogo: una fila de selectores redondeados. */
    .cot-filtros { display:flex; gap:8px; align-items:center; margin-bottom:12px; }
    .cot-filtros label { position:relative; flex:1 1 0; min-width:0; font-size:0; line-height:0; }
    .cot-filtros label::after { content:''; position:absolute; right:13px; top:50%; width:6px; height:6px;
        border-right:1.6px solid var(--muted); border-bottom:1.6px solid var(--muted);
        transform:translateY(-70%) rotate(45deg); pointer-events:none; }
    .cot-filtros select { -webkit-appearance:none; appearance:none; width:100%; height:38px; padding:0 32px 0 14px;
        border:1px solid var(--border); border-radius:999px; background:var(--surface); color:var(--muted);
        font:inherit; font-size:13px; line-height:38px; cursor:pointer; text-overflow:ellipsis;
        transition:border-color .15s, background-color .15s, color .15s; }
    .cot-filtros select:hover { border-color:var(--muted); color:var(--text); }
    .cot-filtros select:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }
    .cot-filtros select:not(:has(option[value=""]:checked)) { border-color:var(--primary); background:var(--primary-soft);
        color:var(--primary); font-weight:600; }
    .cot-filtros label:has(select:not(:has(option[value=""]:checked)))::after { border-color:var(--primary); }
    .cot-filtros select option { color:var(--text); background:var(--surface); font-weight:400; }
    .cot-filtros-x { flex:0 0 38px; height:38px; display:inline-flex; align-items:center; justify-content:center;
        border:1px solid var(--border); border-radius:999px; background:var(--surface); color:var(--muted); cursor:pointer; }
    .cot-filtros-x:hover { background:var(--danger-soft); color:var(--danger); border-color:transparent; }
    .cot-filtros-x svg { width:16px; height:16px; }
    @media (max-width:760px) {
        .cot-filtros { flex-wrap:wrap; }
        .cot-filtros label { flex:1 1 calc(50% - 4px); }
    }
    .cot-prow-fecha { width:auto; padding:5px 8px; font-size:12.5px; margin-top:4px; }
    .cot-btn-x { background:transparent; color:var(--muted); border:1px solid var(--border); border-radius:9px; padding:6px 11px; cursor:pointer; font-weight:600; font-size:13px;
                 transition:background .14s ease, color .14s ease, border-color .14s ease, transform .12s var(--erp-ease); }
    .cot-btn-x:hover { background:var(--danger-soft); color:var(--danger); border-color:transparent; }
    .cot-btn-x:active { transform:scale(.96); }
    .cot-toggle-lbl { display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; color:var(--muted); }
    .cot-regalo { display:inline-flex; align-items:center; }

    /* Botón de ícono minimalista (acciones de fila / pagos) */
    .cot-ico-btn { width:34px; height:34px; border-radius:9px; border:1px solid var(--border); background:var(--surface); color:var(--muted);
                   cursor:pointer; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto;
                   transition:background .14s ease, color .14s ease, border-color .14s ease, transform .12s var(--erp-ease); }
    .cot-ico-btn:hover { background:var(--surface-2); color:var(--text); }
    .cot-ico-btn:active { transform:scale(.9); }
    .cot-ico-btn.danger { background:var(--danger-soft); color:var(--danger); border-color:transparent; }
    .cot-ico-btn.danger:hover { background:var(--danger); color:#fff; }
    .cot-ico-btn svg { width:16px; height:16px; }

    /* Interruptor Regalo (píldora) */
    .cot-switch { display:inline-flex; align-items:center; gap:7px; cursor:pointer; font-size:12.5px; font-weight:600; color:var(--muted); user-select:none; }
    .cot-switch input { position:absolute; opacity:0; width:0; height:0; }
    .cot-switch .track { width:38px; height:22px; border-radius:999px; background:var(--surface-2); border:1px solid var(--border); position:relative; transition:background .18s var(--erp-ease), border-color .18s ease; flex:0 0 auto; }
    .cot-switch .track::after { content:""; position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.25); transition:transform .2s var(--erp-ease); }
    .cot-switch input:checked + .track { background:var(--green); border-color:transparent; }
    .cot-switch input:checked + .track::after { transform:translateX(16px); }
    .cot-switch input:checked ~ .lbl { color:var(--green); }

    /* Toggle "fijo/auto" de un pago */
    .cot-lock { display:inline-flex; align-items:center; gap:7px; padding:6px 11px; border-radius:9px; border:1px solid var(--border);
                background:var(--surface); color:var(--muted); cursor:pointer; font-size:12.5px; font-weight:600; font-family:inherit;
                transition:background .14s ease, color .14s ease, border-color .14s ease, transform .12s var(--erp-ease); }
    .cot-lock:hover { background:var(--surface-2); color:var(--text); }
    .cot-lock:active { transform:scale(.96); }
    .cot-lock.on { background:var(--primary-soft); color:var(--primary); border-color:transparent; }
    .cot-lock svg { width:14px; height:14px; }

    /* Botón "agregar" con borde punteado */
    .cot-add { display:inline-flex; align-items:center; gap:6px; padding:9px 13px; border-radius:10px; border:1px dashed var(--border);
               background:transparent; color:var(--primary); cursor:pointer; font-size:13px; font-weight:600; font-family:inherit;
               transition:background .14s ease, border-color .14s ease, transform .12s var(--erp-ease); }
    .cot-add:hover { background:var(--primary-soft); border-color:transparent; }
    .cot-add:active { transform:scale(.97); }

    /* Encabezado y resumen del plan de pagos */
    .cot-pay-head { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:4px; }
    .cot-pay-head b { font-size:14px; }
    .cot-pay-pct { color:var(--muted); font-size:12px; margin-top:2px; }
    .cot-pay-mini { display:flex; align-items:center; gap:5px; }
    .cot-pay-mini input { width:64px; text-align:right; padding:7px 8px; border:1px solid var(--border); border-radius:8px; font-size:13px; background:var(--surface); color:var(--text); outline:none; }
    .cot-pay-mini input:focus { border-color:var(--primary); }
    .cot-pay-mini span { font-size:12px; color:var(--muted); }
    .cot-pay-sum { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 14px; border-radius:12px;
                   background:var(--surface-2); color:var(--muted); font-size:13.5px; font-weight:600; }
    .cot-pay-sum.ok { background:var(--green-soft); color:var(--green); }
    .cot-pay-sum.bad { background:var(--danger-soft); color:var(--danger); }

    /* Control segmentado (contado / en pagos) */
    .cot-seg { display:flex; background:var(--surface-2); border:1px solid var(--border); border-radius:12px; padding:4px; gap:4px; }
    .cot-seg-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:7px; border:none; background:transparent;
                   color:var(--muted); font-weight:600; font-size:13.5px; padding:9px 12px; border-radius:9px; cursor:pointer; font-family:inherit;
                   transition:background .15s ease, color .15s ease, box-shadow .15s ease, transform .12s var(--erp-ease); }
    .cot-seg-btn:active { transform:scale(.98); }
    .cot-seg-btn.on { background:var(--surface); color:var(--primary); box-shadow:0 1px 4px rgba(17,24,39,.10); }

    /* Stepper de meses */
    .cot-step { display:inline-flex; align-items:center; border:1px solid var(--border); border-radius:10px; overflow:hidden; background:var(--surface); }
    .cot-step button { width:32px; height:32px; border:none; background:transparent; color:var(--text); cursor:pointer; font-size:17px; line-height:1;
                       display:flex; align-items:center; justify-content:center; transition:background .13s ease; }
    .cot-step button:hover { background:var(--surface-2); }
    .cot-step button:active { background:var(--primary-soft); }
    .cot-step .val { min-width:38px; text-align:center; font-weight:700; font-size:14px; border-left:1px solid var(--border); border-right:1px solid var(--border); align-self:stretch; display:flex; align-items:center; justify-content:center; }

    /* Contenedor y filas del plan */
    .cot-plan { border:1px solid var(--border); border-radius:14px; }
    .cot-plan-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 14px; border-bottom:1px solid var(--border); }
    .cot-plan-head b { font-size:14px; }
    .cot-prow { display:flex; align-items:center; gap:10px 12px; padding:12px 14px; border-bottom:1px solid var(--border); flex-wrap:wrap; }
    .cot-prow-num { width:26px; height:26px; border-radius:50%; background:var(--primary-soft); color:var(--primary); font-size:12px; font-weight:800;
                    display:flex; align-items:center; justify-content:center; flex:0 0 auto; }
    .cot-prow-info { flex:1; min-width:110px; }
    .cot-prow-name { font-weight:600; font-size:14px; line-height:1.2; }
    .cot-prow-date { color:var(--muted); font-size:12px; margin-top:2px; }
    .cot-plan-foot { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 14px; flex-wrap:wrap; }
    /* Diseño del cotizador (cotización y venta). Sobrio y con los tokens del
       sistema: sin degradados, brillos ni colores fijos; funciona igual en claro
       y oscuro. Solo acomoda los paneles y da tamaño a los íconos. */
    .venta-panel-icon { display:inline-grid; place-items:center; flex:none; width:30px; height:30px; border-radius:8px;
                        background:var(--primary-soft); color:var(--primary); }
    .venta-panel-icon svg { width:16px; height:16px; }

    /* Acomodo: cada columna fluye sola (datos + ficha | productos + resumen), sin huecos. */
    .venta-form .cot-grid { grid-template-columns:minmax(300px,.82fr) minmax(0,1.8fr); gap:18px; }

    /* Encabezados de panel */
    .venta-form .cot-panel-head { display:flex; align-items:center; gap:10px; padding:16px 20px 4px; font-size:14px; font-weight:600; }
    .venta-form .cot-panel-head small { display:block; margin-top:1px; color:var(--muted); font-size:12px; font-weight:400; letter-spacing:0; }
    .venta-form .venta-panel-title { display:flex; align-items:center; gap:10px; }

    /* Cliente + detalles en una sola tarjeta */
    .venta-form .venta-data-card { border:1px solid var(--border); border-radius:14px; background:var(--surface); }
    .venta-form .venta-data-card .cot-panel { border:0; border-radius:0; background:transparent; }
    .venta-form .venta-data-card .cot-panel:first-child { border-bottom:1px solid var(--border); }
    .venta-form .venta-data-card .cot-panel:nth-child(2) > .cot-panel-head { display:none; }
    .venta-form .venta-data-card .cot-panel:nth-child(2) > .cot-panel-body { padding-top:16px; }

    /* Campos con ícono */
    .venta-form .venta-field-label { display:flex; align-items:center; gap:3px; }
    .venta-form .venta-field-label b { color:var(--danger); font-weight:600; }
    .venta-form .venta-input-with-icon { position:relative; }
    .venta-form .venta-input-with-icon > svg { position:absolute; z-index:1; left:12px; top:50%; width:16px; height:16px;
                                               transform:translateY(-50%); color:var(--muted); pointer-events:none; }
    .venta-form .venta-input-with-icon .cot-input { padding-left:38px; }
    /* Safari (Mac/iPhone) ignora el padding de un select nativo y el texto
       se encimaba con el ícono: se dibuja el select a mano con su flecha. */
    .venta-form .venta-input-with-icon select.cot-input {
        -webkit-appearance:none; appearance:none; padding-right:40px; cursor:pointer; text-overflow:ellipsis;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right 14px center; background-size:18px 18px; }
    .venta-form .venta-textarea-icon > svg { top:13px; transform:none; }

    /* Ficha técnica: un buscador sencillo, sin ilustración */
    .venta-form .ficha-dropzone { position:relative; }
    .venta-form .ficha-upload-icon,
    .venta-form .ficha-dropzone > strong,
    .venta-form .ficha-dropzone > span { display:none; }
    .venta-form .ficha-search-wrap { position:relative; }
    .venta-form .ficha-search-wrap > svg { position:absolute; z-index:1; left:12px; top:50%; width:16px; height:16px;
                                           transform:translateY(-50%); color:var(--muted); pointer-events:none; }
    .venta-form .ficha-search-wrap .cot-input { padding-left:38px; }

    /* Productos */
    .venta-form .cot-filtros .filtro-icon { display:none; }
    .venta-form .venta-empty-products { display:flex; flex-direction:column; align-items:center; gap:3px; padding:22px 10px;
                                        color:var(--muted); font-size:13px; text-align:center; }
    .venta-form .venta-empty-products img { display:none; }
    .venta-form .venta-empty-products strong { color:var(--text); font-size:14px; font-weight:600; }

    /* Resumen: captura a la izquierda, totales a la derecha */
    .venta-form .cot-totes { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(240px,.9fr); column-gap:28px; align-items:start; }
    .venta-form .cot-tote-row { display:grid; grid-template-columns:110px minmax(0,1fr); grid-column:1; min-width:0; margin:6px 0; }
    .venta-form .cot-tote-row > label { display:flex; align-items:center; gap:8px; min-width:0; }
    .venta-form .cot-tote-row > div { display:flex; min-width:0; }
    .venta-form .cot-tote-row > .cot-input { width:100%; max-width:none; }
    .venta-form .cot-tote-row #descuento_tipo { flex:0 0 86px; max-width:86px !important; }
    .venta-form .cot-tote-row #descuento_valor,
    .venta-form .cot-tote-row #cupon_codigo { flex:1 1 0; min-width:0; max-width:none; }
    #cuponMsg:empty { display:none; }
    .venta-form .cot-tote-row #cuponMsg { grid-column:2; }
    .venta-form .cot-row-icon { width:15px; height:15px; color:var(--muted); flex:none; }
    .venta-form .cot-iva-toggle { grid-column:1; font-weight:600; font-size:14px; }
    .venta-form .cot-iva-toggle input { width:16px; height:16px; accent-color:var(--primary); }
    .venta-form .cot-totes > .cot-line,
    .venta-form .cot-totes > .cot-cuenta { grid-column:1 / -1; }
    .venta-form .cot-summary-card { grid-column:2; grid-row:1 / span 4; min-width:0; padding:2px 14px 6px;
                                    border:1px solid var(--border); border-radius:12px; background:var(--surface-2); }
    .venta-form .cot-summary-card .cot-line:first-child { border-top:0; }

    /* Forma de pago, dentro del mismo panel del resumen */
    .venta-form .venta-payment-panel { margin-top:18px; border:0; border-top:1px solid var(--border); border-radius:0; background:transparent; }
    .venta-form .venta-payment-panel .cot-panel-head { padding:16px 0 4px; }
    .venta-form .venta-payment-panel .cot-panel-body { padding:12px 0 0; }

    @media (max-width:1100px) {
        .venta-form .cot-grid { grid-template-columns:1fr; }
        .venta-form .cot-totes { grid-template-columns:1fr; }
        .venta-form .cot-summary-card { grid-column:1; grid-row:auto; margin-top:8px; }
    }
</style>

<script>
(function () {
    window.VENTA_EMPTY_IMAGE = @json(asset('images/ventas/ventas-sin-productos.png'));
    window.COT_NOMBRE_DOC = @json($nombreDoc);
    const ROUTES = { clientes: @json($rClientes), productos: @json($rProductos), fichas: @json($rFichas) };
    const INITIAL = @json($initial);
    const MOSTRAR_STOCK = @json($mostrarStock);
    const COLUMNAS = MOSTRAR_STOCK ? 10 : 9;
    // Con cobros aplicados a alguna parcialidad, el plan no se toca desde aquí.
    const PLAN_BLOQUEADO = @json((bool) ($planBloqueado ?? false));
    const IVA = 0.16;
    // Cupones: el servidor valida y calcula (MotorDeCupones). Aquí solo se muestra.
    const CUPON = {
        url: @json(route('promociones.cupones.comprobar')),
        cotizacion_id: @json(optional(request()->route('cotizacion'))->id ?? (request()->integer('cotizacion') ?: null)),
        venta_id: @json(optional(request()->route('venta'))->id),
        csrf: @json(csrf_token()),
    };

    const ICON_TRASH = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
    const ICON_LOCK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
    const ICON_UNLOCK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>';
    const ICON_X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

    const state = {
        cuenta: (INITIAL.equipos_a_cuenta || []).map(r => ({ tipo: r.tipo || '', subtipo: r.subtipo || '', marca: r.marca || '', modelo: r.modelo || '', no_serie: r.no_serie || '', valor: +r.valor || 0 })),
        customer: INITIAL.customer,
        items: (INITIAL.items || []).map(i => ({
            tipo_item: i.tipo_item, equipo_id: i.equipo_id, paquete_id: i.paquete_id, producto_id: i.producto_id,
            nombre: i.nombre, modelo: i.modelo, marca: i.marca, imagen: i.imagen,
            cantidad: +i.cantidad || 1, precio_unitario: +i.precio_unitario || 0,
            sobreprecio: +i.sobreprecio || 0, es_regalo: !!i.es_regalo,
            stock: +i.stock || 0, piezas: i.piezas || [], seriales: i.seriales || [], abierto: false,
        })),
        pagos: (INITIAL.pagos || []).map(p => ({ ...p, porcentaje:+p.porcentaje, monto:+p.monto, bloqueado:!!p.bloqueado })),
        fichas: INITIAL.fichas || [],
        meses: (+INITIAL.num_meses > 0 ? +INITIAL.num_meses : 2),
        // Solo hay modo manual: cada pago tiene su propia fecha, editable.
        // La frecuencia solo propone la fecha del pago que se agrega.
        modoPagos: 'manual',
        frecuenciaDias: 30,
    };

    const money = n => '$' + (Math.round((+n || 0) * 100) / 100).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const $ = id => document.getElementById(id);
    const num = v => { const n = parseFloat(String(v).replace(/[^0-9.\-]/g, '')); return isNaN(n) ? 0 : n; };
    // Los campos de importes no arrancan con un 0 escrito (estorba al
    // capturar): si vale 0 se muestran vacíos, con el 0 solo de guía.
    const sinCero = v => (num(v) === 0 ? '' : v);
    const MESES_ABBR = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    const fmtFecha = s => { if (!s) return ''; const d = new Date(s + 'T00:00:00'); return `${String(d.getDate()).padStart(2,'0')} ${MESES_ABBR[d.getMonth()]} ${d.getFullYear()}`; };

    /* ==========================================================
       Stock y piezas

       Un paquete no tiene stock propio (lo tienen los productos que lo
       componen), así que ahí no se muestra nada.
    ========================================================== */
    function celdaStock(it, idx) {
        if (it.tipo_item !== 'producto') return '<span style="color:var(--muted);">—</span>';

        const stock = +it.stock || 0;
        const elegidas = (it.seriales || []).length;
        const falta = it.cantidad > stock;

        const color = falta ? 'var(--danger)' : (stock > 0 ? 'var(--green)' : 'var(--muted)');
        const texto = `<b style="color:${color};">${stock}</b> <span style="color:var(--muted); font-size:12px;">disp.</span>`;

        // Sin piezas identificadas no hay nada que elegir.
        if (!(it.piezas || []).length) return texto;

        const etiqueta = elegidas ? `${elegidas} elegida(s)` : 'Elegir';

        return `${texto}<br><button type="button" class="cot-link" data-piezas="${idx}">${etiqueta}</button>`;
    }

    function filaDePiezas(it, idx) {
        const tr = document.createElement('tr');
        const elegidas = it.seriales || [];

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const chips = it.piezas.map(p => {
            const puesta = elegidas.includes(p.id);
            const detalle = [p.no_serie, p.condicion === 'usado' ? 'usado' : null].filter(Boolean).join(' · ');
            const texto = [p.no_serie, p.codigo].filter(Boolean).join(' ').toLowerCase();

            return `<label class="cot-pieza ${puesta ? 'puesta' : ''}" data-pieza-texto="${esc(texto)}">
                        <input type="checkbox" data-pieza="${idx}" value="${p.id}" ${puesta ? 'checked' : ''}>
                        <span class="cod">${p.codigo || 'sin etiqueta'}</span>
                        ${detalle ? `<span class="det">${detalle}</span>` : ''}
                    </label>`;
        }).join('');

        const sobran = elegidas.length > it.cantidad;

        tr.innerHTML = `
            <td colspan="${COLUMNAS}" style="background:var(--surface-2); padding:14px 16px;">
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                    <b style="font-size:13px;">¿Cuáles piezas se entregan?</b>
                    <span style="color:${sobran ? 'var(--danger)' : 'var(--muted)'}; font-size:12.5px;">
                        ${elegidas.length} de ${it.cantidad} elegida(s)${sobran ? ' — sobran' : ''}
                    </span>
                    <span style="flex:1;"></span>
                    <button type="button" class="cot-link" data-piezas-cerrar="${idx}">Cerrar</button>
                </div>
                <div class="cot-serie-busca">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.5" y2="16.5"/></svg>
                    <input type="text" class="cot-input" data-serie-busca="${idx}" value="${esc(it.buscaSerie || '')}"
                           placeholder="Escribe o escanea el número de serie y da Enter" autocomplete="off" aria-label="Buscar número de serie">
                </div>
                <div class="cot-piezas">${chips}</div>
                <p class="cot-serie-nada" data-serie-nada="${idx}" hidden>Ninguna pieza disponible tiene esa serie.</p>
                <p style="margin:10px 0 0; color:var(--muted); font-size:12.5px;">
                    Si no eliges ninguna, el sistema toma las más antiguas.
                </p>
            </td>`;

        return tr;
    }

    // Último total del contrato visto por recalc(): para saber si cambió.
    let contratoPrevio = null;

    function bindAutocomplete(inputEl, resultsEl, url, onPick, render, opciones = {}) {
        let timer = null, revision = 0;
        const mensaje = texto => {
            const el = document.createElement('div');
            el.className = 'cot-ac-item';
            el.textContent = texto;
            resultsEl.replaceChildren(el);
            resultsEl.classList.add('open');
        };
        let pagina = 1, hayMas = false, cargando = false;
        const item = d => {
            const el = document.createElement('div');
            el.className = 'cot-ac-item';
            el.innerHTML = render(d);
            el.addEventListener('click', () => { onPick(d); resultsEl.classList.remove('open'); });
            return el;
        };
        const pie = () => {
            resultsEl.querySelectorAll('.cot-ac-nota, .cot-ac-alta').forEach(n => n.remove());
            if (hayMas) {
                const n = document.createElement('div');
                n.className = 'cot-ac-item cot-ac-nota';
                n.textContent = cargando ? 'Cargando más…' : 'Baja para ver más';
                resultsEl.appendChild(n);
            }
            if (opciones.alta) resultsEl.appendChild(opciones.alta());
        };
        // Al llegar al final de la lista se trae la siguiente página.
        if (opciones.porPagina) resultsEl.addEventListener('scroll', () => {
            if (!hayMas || cargando || resultsEl.scrollTop + resultsEl.clientHeight < resultsEl.scrollHeight - 60) return;
            cargando = true; pie();
            const actual = revision;
            const params = new URLSearchParams({ q: inputEl.value.trim(), pagina: pagina + 1, ...(opciones.parametros?.() || {}) });
            fetch(url + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    if (actual !== revision) return;
                    pagina++;
                    hayMas = data.length >= opciones.porPagina;
                    resultsEl.querySelectorAll('.cot-ac-nota, .cot-ac-alta').forEach(n => n.remove());
                    data.forEach(d => resultsEl.appendChild(item(d)));
                })
                .catch(() => {})
                .finally(() => { cargando = false; if (actual === revision) pie(); });
        });
        const run = () => {
            clearTimeout(timer);
            const actual = ++revision;
            pagina = 1; hayMas = false; cargando = false;
            const params = new URLSearchParams({ q: inputEl.value.trim(), ...(opciones.parametros?.() || {}) });
            if (opciones.sinResultados) mensaje('Buscando…');
            fetch(url + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => { if (!r.ok) throw new Error('No se pudieron cargar los resultados.'); return r.json(); })
                .then(data => {
                    if (actual !== revision) return;
                    resultsEl.innerHTML = '';
                    resultsEl.scrollTop = 0;
                    if (!data.length) {
                        if (opciones.sinResultados) mensaje(opciones.sinResultados);
                        else if (opciones.alta) { resultsEl.replaceChildren(opciones.alta()); resultsEl.classList.add('open'); }
                        else resultsEl.classList.remove('open');
                        return;
                    }
                    data.forEach(d => resultsEl.appendChild(item(d)));
                    hayMas = !!opciones.porPagina && data.length >= opciones.porPagina;
                    pie();
                    resultsEl.classList.add('open');
                }).catch(() => { if (actual === revision) mensaje('No se pudieron cargar los resultados. Intenta de nuevo.'); });
        };
        inputEl.addEventListener('input', () => { revision++; clearTimeout(timer); timer = setTimeout(run, 220); });
        inputEl.addEventListener('focus', run);
        document.addEventListener('click', e => { if (!resultsEl.contains(e.target) && e.target !== inputEl) resultsEl.classList.remove('open'); });
        return run;
    }

    function renderCliente() {
        const box = $('clienteSelected');
        if (!state.customer) { box.style.display = 'none'; return; }

        const c = state.customer;

        // Solo se dibuja el dato que existe: un renglón vacío estorba más
        // de lo que informa.
        const dato = (etiqueta, valor) => valor
            ? `<div class="cli-dato"><span class="e">${etiqueta}</span><span class="v">${valor}</span></div>`
            : '';

        const saldo = +c.saldo || 0;

        box.style.display = 'block';
        box.innerHTML = `
            <div class="cli-cab">
                <div style="min-width:0; flex:1;">
                    <b>${c.nombre}</b>
                    ${c.categoria ? `<span class="cli-cat">${c.categoria}</span>` : ''}
                    ${c.activo === false ? '<span class="cli-baja">Inactivo</span>' : ''}
                </div>
                <button type="button" id="clienteClear" class="cot-ico-btn" title="Quitar cliente" aria-label="Quitar cliente">${ICON_X}</button>
            </div>

            <div class="cli-datos">
                ${dato('Teléfono', c.telefono)}
                ${dato('Correo', c.correo)}
                ${dato('RFC', c.rfc)}
                ${dato('Dirección', c.direccion)}
                ${dato('Asesor', c.asesor)}
                ${dato('Conocido por', c.conocido)}
            </div>

            ${c.comentarios ? `<p class="cli-nota">${c.comentarios}</p>` : ''}

            <div class="cli-historial">
                <span><b>${c.compras || 0}</b> compra(s)</span>
                <span><b>${c.cotizaciones || 0}</b> cotización(es)</span>
                ${c.ultima_compra ? `<span>Última: <b>${c.ultima_compra}</b></span>` : ''}
            </div>

            ${saldo > 0
                ? `<p class="cli-debe">Debe <b>${money(saldo)}</b> de compras anteriores.</p>`
                : (c.compras ? '<p class="cli-alcorriente">Al corriente con sus pagos.</p>' : '')}`;

        $('clienteClear').addEventListener('click', () => { state.customer = null; $('clienteSearch').focus(); renderCliente(); mostrarSelectorCongreso(true); });
    }
    /*
    | Si al cliente lo conocimos en un congreso, la propuesta toma ese
    | congreso sola y el selector se esconde: queda una línea con el nombre
    | y un botón "Cambiar" por si hace falta otro.
    */
    function mostrarSelectorCongreso(ver) {
        $('congresoCampo').hidden = !ver;
        $('congresoResumen').hidden = ver;
    }
    function congresoDelCliente(c) {
        const select = $('congreso_id');
        const opcion = c && c.congreso_id ? select.querySelector(`option[value="${c.congreso_id}"]`) : null;

        if (opcion) {
            select.value = String(c.congreso_id);
            $('congresoNombre').textContent = opcion.textContent.trim();
            mostrarSelectorCongreso(false);
        } else {
            mostrarSelectorCongreso(true);
        }
    }
    $('congresoCambiar').addEventListener('click', () => {
        mostrarSelectorCongreso(true);
        $('congreso_id').focus();
    });

    const elegirClienteCot = d => { state.customer = d; $('clienteSearch').value = ''; renderCliente(); congresoDelCliente(d); };
    const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    bindAutocomplete($('clienteSearch'), $('clienteResults'), ROUTES.clientes,
        elegirClienteCot,
        d => `<b>${escHtml(d.nombre)}</b><small>${escHtml([d.telefono, d.rfc, d.correo].filter(Boolean).join(' · '))}</small>`,
        {
            porPagina: {{ \App\Services\Cotizaciones\BuscadorCotizador::CLIENTES_POR_PAGINA }},
            // Siempre a la mano, al final de la lista: dar de alta al que no aparece.
            alta: $('ncDlg') ? () => {
                const el = document.createElement('div');
                el.className = 'cot-ac-item cot-ac-alta';
                el.textContent = '+ Nuevo cliente' + ($('clienteSearch').value.trim() ? ': ' + $('clienteSearch').value.trim() : '');
                el.addEventListener('click', () => { $('clienteResults').classList.remove('open'); abrirNuevoCliente(); });
                return el;
            } : null,
        });

    /* ---------- Nuevo cliente en modal ---------- */
    function abrirNuevoCliente() {
        const dlg = $('ncDlg');
        if (!dlg) return;
        const f = $('ncForm'), q = $('clienteSearch').value.trim();
        f.reset();
        $('ncError').hidden = true;
        // Lo que ya tecleó en el buscador suele ser el nombre o el teléfono.
        const partes = q.split(/\s+/).filter(Boolean);
        if (partes.length && !/\d|@/.test(q)) {
            f.nombre.value = partes.slice(0, Math.max(1, partes.length - 1)).join(' ');
            f.apellido.value = partes.length > 1 ? partes[partes.length - 1] : '';
        } else if (/^[\d\s-]{7,}$/.test(q)) {
            f.telefono.value = q;
        }
        const sel = $('congreso_id');
        const cong = sel && sel.value ? sel.options[sel.selectedIndex].textContent.trim() : '';
        $('ncCongreso').textContent = cong ? 'Se registra como conocido en: ' + cong : '';
        $('ncCongreso').hidden = !cong;
        dlg.showModal();
        setTimeout(() => (f.nombre.value ? (f.apellido.value ? f.telefono : f.apellido) : f.nombre).focus(), 40);
    }
    if ($('ncDlg')) {
        const dlg = $('ncDlg'), f = $('ncForm'), btn = $('ncGuardar');
        const error = html => { $('ncError').innerHTML = html; $('ncError').hidden = false; };
        // Trae al cliente completo (historial, saldo, congreso) como lo da el buscador.
        const usarCliente = async (id, respaldo) => {
            try {
                const r = await fetch(ROUTES.clientes + '?' + new URLSearchParams({ id }), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const lista = await r.json();
                elegirClienteCot(lista.find(c => String(c.id) === String(id)) || respaldo);
            } catch (e) { elegirClienteCot(respaldo); }
        };
        $('clienteNuevoBtn')?.addEventListener('click', abrirNuevoCliente);
        $('ncCancelar').addEventListener('click', () => dlg.close());
        f.addEventListener('submit', async e => {
            e.preventDefault();
            $('ncError').hidden = true;
            const falta = ['nombre', 'apellido', 'telefono', 'direccion'].filter(n => !f[n].value.trim());
            if (falta.length) { f[falta[0]].focus(); error('Llena nombre, apellido, teléfono y dirección.'); return; }
            if (f.gmail.value.trim() && !f.gmail.checkValidity()) { f.gmail.focus(); error('Revisa el correo.'); return; }
            const datos = new FormData(f);
            if ($('congreso_id')?.value) datos.append('congreso_id', $('congreso_id').value);
            btn.disabled = true; btn.textContent = 'Guardando…';
            try {
                const r = await fetch(@json(route('commercial.clientes.store')), { method: 'POST', body: datos,
                    headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await r.json().catch(() => ({}));
                if (r.ok && data.id) {
                    await usarCliente(data.id, { id: data.id, nombre: [data.nombre, data.apellido].filter(Boolean).join(' '), telefono: data.telefono });
                    dlg.close();
                    window.showToast?.('Cliente guardado y elegido.', 'success');
                    return;
                }
                const sim = data.cliente_similar;
                if (sim && sim.cliente) {
                    error(escHtml(sim.mensaje) + '<br><button type="button" id="ncUsar">Usar a ' + escHtml(sim.cliente.nombre) + '</button>');
                    $('ncUsar').addEventListener('click', async () => {
                        await usarCliente(sim.cliente.id, { id: sim.cliente.id, nombre: sim.cliente.nombre, telefono: sim.cliente.telefono });
                        dlg.close();
                    });
                } else if (data.errors) {
                    error(Object.values(data.errors).flat().map(escHtml).join('<br>'));
                } else if (r.status === 403) {
                    error('No tienes permiso para registrar clientes.');
                } else {
                    error(escHtml(data.message || 'No se pudo guardar el cliente. Intenta otra vez.'));
                }
            } catch (err) {
                error('No se pudo guardar. Revisa tu conexión.');
            } finally {
                btn.disabled = false; btn.textContent = 'Guardar y usar';
            }
        });
    }

    // Un solo aviso aunque se insista con el signo de menos.
    let avisoSobreprecio = 0;
    function avisarSobreprecioNegativo() {
        if (Date.now() - avisoSobreprecio < 2500) return;
        avisoSobreprecio = Date.now();
        window.showToast?.('El sobreprecio solo acepta cantidades positivas. Para bajar el precio usa el campo Descuento.', 'warn');
    }

    function renderItems() {
        const body = $('itemsBody');
        body.innerHTML = '';
        if (!state.items.length) {
            body.innerHTML = `<tr id="itemsEmpty"><td colspan="${COLUMNAS}"><div class="venta-empty-products"><img src="${window.VENTA_EMPTY_IMAGE || ''}" alt=""><strong>Aún no hay productos agregados</strong><span>Busca y selecciona productos para añadirlos a la ${window.COT_NOMBRE_DOC || 'venta'}.</span></div></td></tr>`;
            recalc(); return;
        }
        state.items.forEach((it, idx) => {
            const tr = document.createElement('tr');
            const sub = it.es_regalo ? 0 : (it.precio_unitario + it.sobreprecio) * it.cantidad;
            const thumb = it.imagen
                ? `<img class="cot-thumb" src="${it.imagen}" alt="">`
                : `<div class="cot-thumb"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>`;
            tr.innerHTML = `
                <td>${thumb}</td>
                <td style="font-weight:600;">${it.nombre}${resumenPaquete(it, idx)}</td>
                <td>${it.modelo || '—'}</td>
                <td>${it.marca || '—'}</td>
                ${MOSTRAR_STOCK ? `<td>${celdaStock(it, idx)}</td>` : ''}
                <td><input type="number" min="1" class="cot-input cot-cell-num" data-k="cantidad" data-i="${idx}" value="${it.cantidad}"></td>
                <td>${it.es_regalo ? '<span style="color:var(--green); font-weight:700;">Regalo</span>' : money(sub)}</td>
                <td><input type="text" inputmode="decimal" class="cot-input cot-cell-num" data-k="sobreprecio" data-i="${idx}" value="${sinCero(it.sobreprecio)}" placeholder="0"></td>
                <td><label class="cot-switch"><input type="checkbox" data-k="es_regalo" data-i="${idx}" ${it.es_regalo ? 'checked' : ''}><span class="track"></span></label></td>
                <td style="text-align:right;"><button type="button" class="cot-ico-btn danger" data-del="${idx}" title="Eliminar" aria-label="Eliminar">${ICON_TRASH}</button></td>`;
            body.appendChild(tr);

            // Lo que trae el paquete: cada pieza en su propio renglón, con su foto.
            filasDePaquete(it).forEach(f => body.appendChild(f));

            // Renglón desplegable para elegir cuáles piezas se entregan.
            if (MOSTRAR_STOCK && it.abierto && (it.piezas || []).length) {
                body.appendChild(filaDePiezas(it, idx));
            }
        });
        body.querySelectorAll('input[data-k]').forEach(inp => {
            inp.addEventListener('input', e => {
                const i = +e.target.dataset.i, k = e.target.dataset.k;
                if (k === 'es_regalo') state.items[i][k] = e.target.checked;
                else if (k === 'cantidad') state.items[i][k] = Math.max(1, parseInt(e.target.value) || 1);
                else if (k === 'sobreprecio') {
                    // Solo cantidades positivas: para bajar el precio está Descuento.
                    if (e.target.value.includes('-')) {
                        e.target.value = e.target.value.replace(/-/g, '');
                        avisarSobreprecioNegativo();
                    }
                    state.items[i][k] = Math.max(0, num(e.target.value));
                }
                else state.items[i][k] = num(e.target.value);
                if (k === 'es_regalo' || k === 'cantidad') renderItems();
                else recalc();
            });
        });
        body.querySelectorAll('button[data-del]').forEach(b => b.addEventListener('click', () => { state.items.splice(+b.dataset.del, 1); renderItems(); }));
        body.querySelectorAll('button[data-paq]').forEach(b => b.addEventListener('click', () => {
            const it = state.items[+b.dataset.paq];
            it.verContenido = it.verContenido === false;
            renderItems();
        }));

        // Abrir y cerrar el selector de piezas.
        body.querySelectorAll('button[data-piezas]').forEach(b => b.addEventListener('click', () => {
            const i = +b.dataset.piezas;
            state.items[i].abierto = !state.items[i].abierto;
            renderItems();
        }));
        body.querySelectorAll('button[data-piezas-cerrar]').forEach(b => b.addEventListener('click', () => {
            state.items[+b.dataset.piezasCerrar].abierto = false;
            renderItems();
        }));

        // Elegir o quitar una pieza concreta.
        body.querySelectorAll('input[data-pieza]').forEach(c => c.addEventListener('change', e => {
            const i = +e.target.dataset.pieza;
            const id = +e.target.value;
            const elegidas = state.items[i].seriales || [];

            state.items[i].seriales = e.target.checked
                ? [...elegidas, id]
                : elegidas.filter(x => x !== id);

            renderItems();
        }));

        // Buscador de serie: al teclear se quedan solo las piezas que la
        // contienen; con Enter (o la pistola, que manda Enter) se marca la que
        // coincide exacto o, si solo queda una, esa.
        body.querySelectorAll('input[data-serie-busca]').forEach(inp => {
            const i = +inp.dataset.serieBusca;
            const caja = inp.closest('td');
            const filtrarSeries = () => {
                const q = inp.value.trim().toLowerCase();
                state.items[i].buscaSerie = inp.value;
                let visibles = 0;
                caja.querySelectorAll('[data-pieza-texto]').forEach(l => {
                    const ok = !q || l.dataset.piezaTexto.includes(q);
                    l.style.display = ok ? '' : 'none';
                    if (ok) visibles++;
                });
                caja.querySelector('[data-serie-nada]').hidden = visibles > 0;
                return q;
            };
            inp.addEventListener('input', filtrarSeries);
            inp.addEventListener('keydown', e => {
                if (e.key === 'Escape') { inp.value = ''; filtrarSeries(); return; }
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const q = filtrarSeries();
                if (!q) return;
                const it = state.items[i];
                const exacta = it.piezas.find(p => [p.no_serie, p.codigo].some(v => String(v || '').toLowerCase() === q));
                const visibles = it.piezas.filter(p => [p.no_serie, p.codigo].filter(Boolean).join(' ').toLowerCase().includes(q));
                const pieza = exacta || (visibles.length === 1 ? visibles[0] : null);
                if (!pieza) {
                    if (typeof showToast === 'function') showToast(visibles.length ? 'Hay varias piezas con eso: escribe la serie completa o márcala.' : 'Ninguna pieza disponible tiene esa serie.', 'warn');
                    return;
                }
                const elegidas = it.seriales || [];
                if (elegidas.includes(pieza.id)) {
                    if (typeof showToast === 'function') showToast('Esa pieza ya estaba elegida.', 'warn');
                } else {
                    it.seriales = [...elegidas, pieza.id];
                }
                it.buscaSerie = '';
                it.enfocarSerie = true;
                renderItems();
            });
            filtrarSeries();
            if (state.items[i].enfocarSerie) {
                state.items[i].enfocarSerie = false;
                inp.focus();
            }
        });

        recalc();
    }
    // Lo que trae un paquete (multiplicado por cuántos paquetes lleva el renglón):
    // un renglón por pieza con su foto, modelo, marca y cantidad. El precio va en el paquete.
    const lineasPaquete = it => (it.tipo_item === 'paquete' && Array.isArray(it.contenido)) ? it.contenido : [];
    function resumenPaquete(it, idx) {
        const lineas = lineasPaquete(it);
        if (!lineas.length) return '';
        const piezas = lineas.reduce((s, l) => s + (+l.cantidad || 0), 0);
        const verContenido = it.verContenido !== false;
        return `<button type="button" class="cot-paq-toggle" data-paq="${idx}" aria-expanded="${verContenido}">
            ${verContenido ? '▾' : '▸'} ${lineas.length} ${lineas.length === 1 ? 'artículo' : 'artículos'}${piezas !== lineas.length ? ' · ' + piezas + ' piezas' : ''}</button>`;
    }
    function filasDePaquete(it) {
        if (it.verContenido === false) return [];
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const n = Math.max(1, parseInt(it.cantidad) || 1);
        const lineas = lineasPaquete(it);
        return lineas.map((l, k) => {
            const tr = document.createElement('tr');
            tr.className = 'cot-paq-fila' + (k === lineas.length - 1 ? ' ultima' : '');
            const foto = l.imagen
                ? `<img class="cot-thumb" src="${esc(l.imagen)}" alt="" loading="lazy">`
                : `<div class="cot-thumb"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>`;
            const resto = COLUMNAS - 4 - (MOSTRAR_STOCK ? 1 : 0) - 1;
            tr.innerHTML = `
                <td><span class="cot-paq-ramal"></span>${foto}</td>
                <td>${esc(l.nombre)}</td>
                <td>${esc(l.modelo) || '—'}</td>
                <td>${esc(l.marca) || '—'}</td>
                ${MOSTRAR_STOCK ? '<td></td>' : ''}
                <td class="cot-paq-cant">${(+l.cantidad || 1) * n} ${((+l.cantidad || 1) * n) === 1 ? 'pieza' : 'piezas'}</td>
                <td colspan="${resto}" class="cot-paq-nota">${k === 0 ? 'Incluido en el paquete' : ''}</td>`;
            return tr;
        });
    }
    function addItem(d) {
        state.items.push({
            tipo_item: d.tipo_item, equipo_id: d.tipo_item === 'equipo' ? d.id : null,
            paquete_id: d.tipo_item === 'paquete' ? d.id : null,
            producto_id: d.tipo_item === 'producto' ? d.id : null,
            nombre: d.nombre, modelo: d.modelo, marca: d.marca, imagen: d.imagen, contenido: d.contenido || [],
            cantidad: 1, precio_unitario: +d.precio || 0, sobreprecio: 0, es_regalo: false,
            // Cuánto hay y cuáles piezas se pueden entregar.
            stock: +d.stock || 0, piezas: d.piezas || [], seriales: [], abierto: false,
        });
        renderItems();
        // El producto solo puede tener una ficha técnica: si la tiene, se adjunta sola.
        if (d.ficha && !state.fichas.some(f => f.id === d.ficha.id)) {
            state.fichas.push(d.ficha);
            renderFichas();
        }
    }
    const filtroTipo = $('prodFilterType'), filtroSubtipo = $('prodFilterSubtype'), filtroMarca = $('prodFilterBrand'), filtroModelo = $('prodFilterModel');
    const buscarProductos = bindAutocomplete($('prodSearch'), $('prodResults'), ROUTES.productos,
        d => { addItem(d); $('prodSearch').value = ''; },
        d => `<b>${d.nombre}</b> <span style="color:var(--muted);">${d.modelo || ''}</span><small>${d.marca || ''} · ${money(d.precio)}</small>`
            + (d.tipo_item === 'paquete' && (d.contenido || []).length
                ? `<small style="display:block; color:var(--muted);">Incluye: ${d.contenido.map(l => l.cantidad + '× ' + l.nombre + (l.modelo ? ' ' + l.modelo : '')).join(' · ')}</small>` : ''), {
            parametros: () => Object.fromEntries([
                ['equipment_type_id', filtroTipo?.value], ['subtype_id', filtroSubtipo?.value], ['brand_id', filtroMarca?.value], ['equipment_model_id', filtroModelo?.value],
            ].filter(([, valor]) => valor)),
            sinResultados: 'No hay productos o paquetes que coincidan con estos filtros.',
        });
    if (filtroTipo) {
        const catalogo = @json($filtrosProductos ?? []);
        const orden = new Intl.Collator('es', { sensitivity: 'base', numeric: true });
        const llenar = (select, opciones, titulo) => {
            select.replaceChildren(new Option(titulo, ''));
            opciones.sort((a, b) => orden.compare(a.nombre, b.nombre)).forEach(opcion => select.add(new Option(opcion.nombre, opcion.id)));
            select.value = '';
        };
        const subtipos = () => catalogo.filter(tipo => !filtroTipo.value || String(tipo.id) === filtroTipo.value).flatMap(tipo => tipo.subtipos);
        const llenarMarcas = () => {
            const marcas = new Map(subtipos().filter(sub => !filtroSubtipo.value || String(sub.id) === filtroSubtipo.value)
                .flatMap(sub => sub.marcas).map(marca => [marca.id, marca]));
            llenar(filtroMarca, Array.from(marcas.values()), 'Todas las marcas');
        };
        const llenarModelos = () => {
            const modelos = new Map(subtipos().filter(sub => !filtroSubtipo.value || String(sub.id) === filtroSubtipo.value)
                .flatMap(sub => sub.marcas).filter(marca => !filtroMarca.value || String(marca.id) === filtroMarca.value)
                .flatMap(marca => marca.modelos || []).map(modelo => [modelo.id, modelo]));
            llenar(filtroModelo, Array.from(modelos.values()), 'Todos los modelos');
        };
        const llenarSubtipos = () => {
            llenar(filtroSubtipo, subtipos(), 'Todos los subtipos');
            llenarMarcas();
            llenarModelos();
        };
        llenar(filtroTipo, catalogo, 'Todos los tipos');
        llenarSubtipos();
        filtroTipo.addEventListener('change', () => { llenarSubtipos(); buscarProductos(); });
        filtroSubtipo.addEventListener('change', () => { llenarMarcas(); llenarModelos(); buscarProductos(); });
        filtroMarca.addEventListener('change', () => { llenarModelos(); buscarProductos(); });
        filtroModelo.addEventListener('change', buscarProductos);
        $('prodFilterClear').addEventListener('click', () => {
            filtroTipo.value = '';
            $('prodSearch').value = '';
            llenarSubtipos();
            buscarProductos();
        });
    }

    function renderFichas() {
        const box = $('fichasSelected');
        box.innerHTML = '';
        state.fichas.forEach((f, idx) => {
            const chip = document.createElement('span');
            chip.className = 'cot-chip';
            chip.innerHTML = `${f.titulo} <button type="button" data-fi="${idx}">×</button>`;
            chip.querySelector('button').addEventListener('click', () => { state.fichas.splice(idx, 1); renderFichas(); });
            box.appendChild(chip);
        });
    }
    bindAutocomplete($('fichaSearch'), $('fichaResults'), ROUTES.fichas,
        d => { if (!state.fichas.some(f => f.id === d.id)) state.fichas.push(d); $('fichaSearch').value = ''; renderFichas(); },
        d => `${d.titulo}`);

    function calcDesglose() {
        let subtotal = 0;
        state.items.forEach(it => { if (!it.es_regalo) subtotal += (it.precio_unitario + it.sobreprecio) * it.cantidad; });
        subtotal = Math.round(subtotal * 100) / 100;
        const dTipo = $('descuento_tipo').value, dVal = num($('descuento_valor').value);
        let descuento = 0;
        if (dVal > 0) descuento = dTipo === 'porcentaje' ? subtotal * Math.min(dVal, 100) / 100 : Math.min(dVal, subtotal);
        descuento = Math.round(descuento * 100) / 100;
        const envio = num($('envio').value);
        const cupon = (state.cupon && state.cupon.valido) ? Math.min(state.cupon.monto, Math.max(0, subtotal - descuento)) : 0;
        const base = Math.max(0, subtotal - descuento - cupon) + envio;
        const iva = $('aplica_iva').checked ? Math.round(base * IVA * 100) / 100 : 0;
        const total = Math.round((base + iva) * 100) / 100;
        const valorACuenta = valorCuenta();
        const contrato = Math.round(Math.max(0, total - valorACuenta) * 100) / 100;
        return { subtotal, descuento, cupon, envio, iva, total, valorACuenta, contrato };
    }
    // Lo que vale todo el equipo a cuenta: la suma de cada renglón.
    function valorCuenta() {
        return Math.round(state.cuenta.reduce((a, r) => a + num(r.valor), 0) * 100) / 100;
    }
    function recalc() {
        const d = calcDesglose();
        $('tSubtotal').textContent = money(d.subtotal);
        $('tDescuento').textContent = '-' + money(d.descuento);
        $('tCuponLinea').style.display = d.cupon > 0 ? '' : 'none';
        $('tCupon').textContent = '-' + money(d.cupon);
        $('tCuponCodigo').textContent = state.cupon && state.cupon.valido ? '(' + state.cupon.codigo + ')' : '';
        revisarCupon();
        $('tEnvio').textContent = money(d.envio);
        $('tIva').textContent = money(d.iva);
        $('tTotal').textContent = money(d.total);
        $('tCuentaLinea').style.display = d.valorACuenta > 0 ? '' : 'none';
        $('tCuenta').textContent = '-' + money(d.valorACuenta);
        $('tContrato').textContent = money(d.contrato);
        if ($('modalidad').value === 'financiamiento') {
            // Si cambió el total (precio, cantidad, descuento, envío, IVA…), los
            // pagos en «Auto» se vuelven a repartir; los «Fijo» conservan su monto.
            // Al abrir un documento guardado se respetan los montos que traía.
            if (contratoPrevio !== null && Math.abs(d.contrato - contratoPrevio) >= 0.005 && state.pagos.length) distribuir();
            renderPagos();
        }
        contratoPrevio = d.contrato;
    }
    ['envio', 'descuento_valor'].forEach(id => $(id).addEventListener('input', recalc));
    $('descuento_tipo').addEventListener('change', recalc);
    $('aplica_iva').addEventListener('change', recalc);

    // ---------- Cupón ----------
    let cuponFirma = '', cuponTimer;
    function cuponDatos() {
        return {
            codigo: (state.cupon && state.cupon.codigo) || '',
            customer_id: state.customer ? state.customer.id : null,
            descuento_tipo: $('descuento_tipo').value,
            descuento_valor: num($('descuento_valor').value),
            cotizacion_id: CUPON.cotizacion_id, venta_id: CUPON.venta_id,
            items: state.items.map(it => ({ tipo_item: it.tipo_item, producto_id: it.producto_id, paquete_id: it.paquete_id, equipo_id: it.equipo_id,
                                           cantidad: it.cantidad, precio_unitario: it.precio_unitario, sobreprecio: it.sobreprecio, es_regalo: it.es_regalo ? 1 : 0 })),
        };
    }
    function pintarCupon(msg, ok) {
        const box = $('cuponMsg');
        box.textContent = msg || '';
        box.style.color = ok ? 'var(--green, #15803d)' : (msg ? 'var(--danger)' : 'var(--muted)');
    }
    async function validarCupon() {
        const datos = cuponDatos();
        if (!datos.codigo) { state.cupon = null; pintarCupon(''); recalc(); return; }
        if (!datos.customer_id) { pintarCupon('Elige primero al cliente.'); return; }
        if (!datos.items.length) { pintarCupon('Agrega productos para calcular el cupón.'); return; }
        cuponFirma = JSON.stringify(datos);
        try {
            const r = await fetch(CUPON.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CUPON.csrf }, body: JSON.stringify(datos) });
            const j = await r.json();
            if (!r.ok) { pintarCupon(j.message || 'No se pudo revisar el cupón.'); return; }
            state.cupon = { codigo: datos.codigo, valido: !!j.valido, monto: +j.descuento || 0 };
            pintarCupon(j.valido ? (j.descripcion + ' · descuento de ' + money(j.descuento)) : j.mensaje, j.valido);
        } catch (e) { pintarCupon('No se pudo revisar el cupón.'); }
        recalc();
    }
    // Si cambian cliente, renglones o descuento, el servidor vuelve a calcular el cupón.
    function revisarCupon() {
        if (!state.cupon || !state.cupon.codigo) return;
        if (JSON.stringify(cuponDatos()) === cuponFirma) return;
        clearTimeout(cuponTimer);
        cuponTimer = setTimeout(validarCupon, 400);
    }
    $('cuponAplicar').addEventListener('click', () => {
        const codigo = $('cupon_codigo').value.trim().toUpperCase();
        $('cupon_codigo').value = codigo;
        state.cupon = codigo ? { codigo, valido: false, monto: 0 } : null;
        cuponFirma = '';
        validarCupon();
    });
    $('cupon_codigo').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $('cuponAplicar').click(); } });
    $('cupon_codigo').addEventListener('input', () => {
        if (!$('cupon_codigo').value.trim() && state.cupon) { state.cupon = null; pintarCupon(''); recalc(); }
    });

    function addMonths(dateStr, m) {
        const base = dateStr ? new Date(dateStr + 'T00:00:00') : new Date();
        const d = new Date(base.getFullYear(), base.getMonth() + m, base.getDate());
        return d.toISOString().slice(0, 10);
    }
    function addDias(dateStr, dias) {
        const base = dateStr ? new Date(dateStr + 'T00:00:00') : new Date();
        const d = new Date(base.getFullYear(), base.getMonth(), base.getDate() + dias);
        return d.toISOString().slice(0, 10);
    }
    function nombrePago(i) {
        if (i === 0) return 'Pago inicial';
        const ord = ['', 'Primer', 'Segundo', 'Tercer', 'Cuarto', 'Quinto', 'Sexto', 'Séptimo', 'Octavo', 'Noveno', 'Décimo', 'Décimo primer', 'Décimo segundo'];
        return (ord[i] || (i + 'º')) + ' pago';
    }
    function rebuildPagos() {
        const meses = Math.max(1, parseInt(state.meses) || 1);
        const hoy = new Date().toISOString().slice(0, 10);
        const prev = state.pagos;

        // Se conservan los pagos que ya hay; si no hay, se proponen el
        // inicial más uno por mes del plazo guardado.
        const frecuencia = Math.max(1, parseInt(state.frecuenciaDias) || 30);
        const count = Math.max(1, prev.length || meses + 1);

        state.pagos = [];
        for (let i = 0; i < count; i++) {
            const p = prev[i];
            state.pagos.push({
                nombre: p ? p.nombre : nombrePago(i),
                fecha: p ? p.fecha : addDias(hoy, i * frecuencia),
                monto: p ? +p.monto : 0,
                porcentaje: p ? +p.porcentaje : 0,
                bloqueado: p ? !!p.bloqueado : false,
            });
        }
        distribuir();
    }
    function distribuir() {
        const contrato = calcDesglose().contrato;
        let sumBloq = 0; const libres = [];
        state.pagos.forEach((p, i) => { if (p.bloqueado) sumBloq += p.monto; else libres.push(i); });
        const restante = Math.round((contrato - sumBloq) * 100) / 100;
        if (libres.length) {
            // Partes iguales con sus decimales; el último libre solo absorbe
            // el centavo del redondeo. Igual que el servidor.
            const cuota = Math.floor(Math.round(restante * 100) / libres.length) / 100;
            libres.forEach((idx, pos) => {
                state.pagos[idx].monto = pos === libres.length - 1
                    ? Math.round((restante - cuota * (libres.length - 1)) * 100) / 100
                    : cuota;
                if (state.pagos[idx].monto < 0) state.pagos[idx].monto = 0;
            });
        }
        state.pagos.forEach(p => { p.porcentaje = contrato > 0 ? Math.round(p.monto / contrato * 10000) / 100 : 0; });
    }
    function addPago() {
        const frecuencia = Math.max(1, parseInt(state.frecuenciaDias) || 30);
        const last = state.pagos[state.pagos.length - 1];
        const fecha = last ? addDias(last.fecha, frecuencia) : new Date().toISOString().slice(0, 10);
        state.pagos.push({ nombre: nombrePago(state.pagos.length), fecha, monto: 0, porcentaje: 0, bloqueado: false });
        distribuir(); renderPagos();
    }
    function renderPagos() {
        const wrap = $('pagosBlock');
        const contrato = calcDesglose().contrato;
        const suma = Math.round(state.pagos.reduce((a, p) => a + (+p.monto || 0), 0) * 100) / 100;
        const cuadra = Math.abs(suma - contrato) < 0.5;

        let html = `<div class="cot-plan">
            <div class="cot-plan-head">
                <b>Plan de pagos</b>
                <span class="cot-lbl" style="margin:0;">Elige la fecha de cada pago</span>
            </div>`;

        state.pagos.forEach((p, idx) => {
            html += `
                <div class="cot-prow">
                    <span class="cot-prow-num">${idx + 1}</span>
                    <div class="cot-prow-info">
                        <div class="cot-prow-name">${p.nombre}</div>
                        <input type="date" data-fecha="${idx}" value="${p.fecha}" class="cot-input cot-prow-fecha" aria-label="Fecha de ${p.nombre}">
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="cot-lock ${p.bloqueado ? 'on' : ''}" data-lock="${idx}" title="Fijo: conserva su monto. Auto: se reparte solo.">${p.bloqueado ? ICON_LOCK : ICON_UNLOCK}${p.bloqueado ? 'Fijo' : 'Auto'}</button>
                        <div class="cot-pay-mini"><input type="text" inputmode="decimal" data-pct="${idx}" value="${sinCero(p.porcentaje)}" placeholder="0"><span>%</span></div>
                        <div class="cot-pay-mini"><input type="text" inputmode="decimal" data-monto="${idx}" value="${sinCero(p.monto)}" placeholder="0" style="width:100px;"><span>MXN</span></div>
                        <button type="button" class="cot-ico-btn danger" data-delp="${idx}" title="Eliminar" aria-label="Eliminar">${ICON_TRASH}</button>
                    </div>
                </div>`;
        });

        html += `
            <div class="cot-plan-foot">
                <button type="button" class="cot-add" id="addPagoBtn"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Agregar pago</button>
                <div class="cot-pay-sum ${cuadra ? 'ok' : 'bad'}"><span>${cuadra ? '✓ Cuadra con el contrato' : '⚠ No cuadra'}</span><span>${money(suma)} / ${money(contrato)}</span></div>
            </div>
        </div>`;

        wrap.innerHTML = html;

        wrap.querySelectorAll('input[data-fecha]').forEach(c => c.addEventListener('change', e => {
            const i = +e.target.dataset.fecha;
            state.pagos[i].fecha = e.target.value;
        }));
        $('addPagoBtn').addEventListener('click', addPago);
        wrap.querySelectorAll('button[data-lock]').forEach(b => b.addEventListener('click', () => {
            const i = +b.dataset.lock; state.pagos[i].bloqueado = !state.pagos[i].bloqueado; distribuir(); renderPagos();
        }));
        wrap.querySelectorAll('input[data-pct]').forEach(c => c.addEventListener('change', e => {
            const i = +e.target.dataset.pct;
            state.pagos[i].monto = Math.round(contrato * num(e.target.value) / 100 * 100) / 100;
            state.pagos[i].bloqueado = true; distribuir(); renderPagos();
        }));
        wrap.querySelectorAll('input[data-monto]').forEach(c => c.addEventListener('change', e => {
            const i = +e.target.dataset.monto;
            state.pagos[i].monto = num(e.target.value); state.pagos[i].bloqueado = true; distribuir(); renderPagos();
        }));
        wrap.querySelectorAll('button[data-delp]').forEach(b => b.addEventListener('click', () => {
            state.pagos.splice(+b.dataset.delp, 1); distribuir(); renderPagos();
        }));
    }
    function toggleModalidad() {
        const val = $('modalidad').value;
        const fin = val === 'financiamiento';
        document.querySelectorAll('.cot-seg-btn').forEach(b => b.classList.toggle('on', b.dataset.mod === val));
        $('pagosBlock').style.display = fin ? 'block' : 'none';
        if (fin) { if (!state.pagos.length) rebuildPagos(); else distribuir(); renderPagos(); }
    }
    document.querySelectorAll('.cot-seg-btn').forEach(b => b.addEventListener('click', () => {
        $('modalidad').value = b.dataset.mod; toggleModalidad();
    }));

    $('cotForm').addEventListener('submit', function (e) {
        if (!state.customer) { e.preventDefault(); showToast('Selecciona un cliente.', 'warn'); return; }
        if (!state.items.length) { e.preventDefault(); showToast('Agrega al menos un producto.', 'warn'); return; }

        const box = $('hiddenInputs'); box.innerHTML = '';
        const add = (name, val) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = val ?? ''; box.appendChild(i); };

        add('customer_id', state.customer.id);
        add('congreso_id', $('congreso_id').value);
        add('garantia_meses', $('garantia_meses').value);
        add('nota_cliente', $('nota_cliente').value);
        add('modalidad', $('modalidad').value);
        add('aplica_iva', $('aplica_iva').checked ? 1 : 0);
        add('descuento_tipo', $('descuento_tipo').value);
        add('descuento_valor', num($('descuento_valor').value));
        add('envio', num($('envio').value));
        add('valor_a_cuenta', valorCuenta());
        // Siempre se manda: vacío = se quitó el equipo a cuenta.
        const cuenta = state.cuenta.filter(r => Object.values(r).some(v => String(v).trim() !== ''));
        if (!cuenta.length) add('equipos_a_cuenta', '');
        cuenta.forEach((r, i) => {
            CAMPOS_CUENTA.forEach(([c]) => add(`equipos_a_cuenta[${i}][${c}]`, r[c]));
            add(`equipos_a_cuenta[${i}][valor]`, num(r.valor));
        });
        add('cupon_codigo', (state.cupon && state.cupon.codigo) || '');
        // El plazo sale de los pagos capturados (inicial + uno por mes): así
        // el servidor no vuelve a agregar los que se borraron.
        add('num_meses', $('modalidad').value === 'financiamiento' ? Math.max(0, state.pagos.length - 1) : 0);

        state.items.forEach((it, i) => {
            add(`items[${i}][tipo_item]`, it.tipo_item);
            add(`items[${i}][equipo_id]`, it.equipo_id ?? '');
            add(`items[${i}][paquete_id]`, it.paquete_id ?? '');
            add(`items[${i}][producto_id]`, it.producto_id ?? '');
            add(`items[${i}][nombre]`, it.nombre);
            add(`items[${i}][modelo]`, it.modelo ?? '');
            add(`items[${i}][marca]`, it.marca ?? '');
            add(`items[${i}][imagen]`, it.imagen ?? '');
            add(`items[${i}][cantidad]`, it.cantidad);
            add(`items[${i}][precio_unitario]`, it.precio_unitario);
            add(`items[${i}][sobreprecio]`, it.sobreprecio);
            add(`items[${i}][es_regalo]`, it.es_regalo ? 1 : 0);

            // Las piezas que se eligieron a mano. Si no se eligió ninguna,
            // el servidor toma las más antiguas.
            (it.seriales || []).forEach(id => add(`items[${i}][seriales][]`, id));
        });

        if ($('modalidad').value === 'financiamiento') {
            state.pagos.forEach((p, i) => {
                add(`pagos[${i}][nombre]`, p.nombre);
                add(`pagos[${i}][fecha]`, p.fecha ?? '');
                add(`pagos[${i}][porcentaje]`, p.porcentaje);
                add(`pagos[${i}][monto]`, p.monto);
                add(`pagos[${i}][bloqueado]`, p.bloqueado ? 1 : 0);
            });
        }
        state.fichas.forEach((f, i) => add(`fichas[${i}]`, f.id));
    });

    // ---------- Equipo a cuenta ----------
    const CAMPOS_CUENTA = [['tipo', 'Tipo'], ['subtipo', 'Subtipo'], ['marca', 'Marca'], ['modelo', 'Modelo'], ['no_serie', 'Núm. de serie']];
    function renderCuenta() {
        const box = $('cuentaLista');
        box.innerHTML = '';
        if (!state.cuenta.length) {
            box.innerHTML = '<p class="cot-cuenta-vacio">Si el cliente entrega equipo, agrégalo con su tipo, subtipo, marca y modelo.</p>';
            return;
        }
        state.cuenta.forEach((r, i) => {
            const fila = document.createElement('div');
            fila.className = 'cot-cuenta-fila';
            CAMPOS_CUENTA.forEach(([c, et]) => {
                const inp = document.createElement('input');
                inp.type = 'text'; inp.className = 'cot-input' + (c === 'no_serie' ? ' cot-cuenta-serie' : '');
                inp.placeholder = et; inp.setAttribute('aria-label', et + ' del equipo a cuenta ' + (i + 1));
                inp.value = r[c] || ''; inp.maxLength = 150;
                if (c !== 'no_serie') inp.setAttribute('list', 'dlCuenta-' + c);
                inp.addEventListener('input', () => { r[c] = inp.value; });
                fila.appendChild(inp);
            });
            const valor = document.createElement('div');
            valor.className = 'cot-cuenta-valor';
            valor.innerHTML = '<span>$</span>';
            const vInp = document.createElement('input');
            vInp.type = 'text'; vInp.inputMode = 'decimal'; vInp.className = 'cot-input cot-num';
            vInp.placeholder = 'Valor'; vInp.setAttribute('aria-label', 'Valor del equipo a cuenta ' + (i + 1));
            vInp.value = sinCero(r.valor);
            vInp.addEventListener('input', () => { r.valor = num(vInp.value); recalc(); });
            valor.appendChild(vInp);
            fila.appendChild(valor);
            const q = document.createElement('button');
            q.type = 'button'; q.className = 'cot-cuenta-quitar'; q.title = 'Quitar'; q.setAttribute('aria-label', 'Quitar equipo a cuenta ' + (i + 1));
            q.textContent = '×';
            q.addEventListener('click', () => { state.cuenta.splice(i, 1); renderCuenta(); recalc(); });
            fila.appendChild(q);
            box.appendChild(fila);
        });
    }
    $('cuentaAgregar').addEventListener('click', () => {
        state.cuenta.push({ tipo: '', subtipo: '', marca: '', modelo: '', no_serie: '', valor: 0 });
        renderCuenta();
        const filas = $('cuentaLista').querySelectorAll('.cot-cuenta-fila');
        filas[filas.length - 1]?.querySelector('input')?.focus();
    });
    // Documentos de antes guardaban un solo valor para todo: pasa al primer
    // equipo (o a un renglón nuevo) para que no se pierda al editar.
    if (+INITIAL.valor_a_cuenta > 0 && valorCuenta() === 0) {
        if (!state.cuenta.length) state.cuenta.push({ tipo: '', subtipo: '', marca: '', modelo: '', no_serie: '', valor: 0 });
        state.cuenta[0].valor = +INITIAL.valor_a_cuenta;
    }
    renderCuenta();

    // Init
    $('congreso_id').value = INITIAL.congreso_id || '';
    // Nuevo con el cliente ya elegido (p. ej. desde su ficha): su congreso.
    if (INITIAL.es_nuevo && !INITIAL.congreso_id && state.customer) congresoDelCliente(state.customer);
    // 0 es un valor válido ("sin garantía"): solo se cae a 6 si no viene nada.
    $('garantia_meses').value = (INITIAL.garantia_meses === null || INITIAL.garantia_meses === undefined || INITIAL.garantia_meses === '') ? 6 : INITIAL.garantia_meses;
    $('nota_cliente').value = INITIAL.nota_cliente || '';
    $('modalidad').value = INITIAL.modalidad || 'contado';
    $('aplica_iva').checked = !!INITIAL.aplica_iva;
    $('envio').value = sinCero(INITIAL.envio);
    $('descuento_tipo').value = INITIAL.descuento_tipo || 'porcentaje';
    $('descuento_valor').value = sinCero(INITIAL.descuento_valor);
    if (INITIAL.cupon_codigo) {
        $('cupon_codigo').value = INITIAL.cupon_codigo;
        state.cupon = { codigo: INITIAL.cupon_codigo, valido: false, monto: 0 };
    }
    renderCliente(); renderItems(); renderFichas(); toggleModalidad();
    if (state.cupon) validarCupon();

    if (PLAN_BLOQUEADO) {
        // Se ve el plan, pero no se edita: modalidad, meses y montos quedan
        // como están. El servidor de todas formas ignora lo que se mande.
        document.querySelectorAll('.cot-seg-btn[data-mod]').forEach(b => { b.disabled = true; b.style.opacity = '.55'; b.style.cursor = 'not-allowed'; });
        const bloque = $('pagosBlock');
        const aviso = document.createElement('div');
        aviso.style.cssText = 'margin-top:16px; padding:10px 12px; border:1px solid var(--border); border-radius:9px; background:var(--surface-2); color:var(--muted); font-size:12.5px;';
        aviso.textContent = 'El plan de pagos ya tiene cobros aplicados y se conserva tal cual. Si cambias montos, la diferencia se reparte entre las parcialidades que aún no se cobran. Para mover fechas o agregar parcialidades usa Cobranza.';
        bloque.parentNode.insertBefore(aviso, bloque);
        bloque.style.pointerEvents = 'none';
        bloque.style.opacity = '.6';
    }
})();
</script>
