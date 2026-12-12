@extends('layouts.dashboard')
@section('title', 'Editar orden '.$o->folio)
@section('page-title', 'Servicio técnico')

{{--
    Editar los datos de la recepción de una orden de servicio: cliente,
    contacto, equipo, cómo llegó, falla, condición, accesorios y cargo de
    diagnóstico. Las fotos se agregan o quitan en la orden (Evidencias).
--}}
@section('content')
    @include('structure.servicio_tecnico._estilos')
    @php
        use App\Models\OrdenServicio as OS;
        $eq = $o->equipo;
        $acc = $o->accesorios ?? [];
        $llegada = old('llegada', $o->llegada ?? 'instalaciones');
        $clienteId = old('customer_id', $o->customer_id);
        $clienteNombre = old('cliente_nombre', $o->clienteTexto());
        $contactoSel = old('contacto_id', old('contacto_nombre') ? 'nuevo' : $o->contacto_id);
        $tipoSel = (string) old('equipment_type_id', $eq?->equipment_type_id);
        $tipoTexto = old('tipo', $eq && ! $eq->equipment_type_id ? $eq->tipo : '');
        $marcados = old('accesorios', $acc['marcados'] ?? []);
        $cargo = old('acepta_cargo_diagnostico', $o->acepta_cargo_diagnostico);
    @endphp

    <x-ui.page-header :title="'Editar '.$o->folio" :back="route('st.show', $o)" />

    @if ($errors->any())
        <x-ui.alert type="danger" style="max-width:880px; margin:0 auto 14px;">Revisa: {{ implode(' ', $errors->all()) }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('st.update', $o) }}" id="edForm" class="rc" novalidate data-live="off">
        @csrf @method('PUT')
        <input type="hidden" name="customer_id" id="edCliente" value="{{ $clienteId }}">
        <input type="hidden" name="cliente_nombre" id="edClienteNombre" value="{{ $clienteNombre }}">

        {{-- 1. Cliente y contacto --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>Cliente y contacto</h3></div>
            <div id="edElegido" class="rc-elegido">
                <div><b id="edElegidoNombre">{{ $clienteNombre }}</b></div>
                @if ($o->venta)
                    <span class="st-sub">Ya tiene venta: el cliente no se cambia.</span>
                @else
                    <button type="button" class="btn btn--ghost" id="edCambiar">Cambiar</button>
                @endif
            </div>
            <div id="edBuscarCaja" hidden>
                <input type="search" id="edBuscar" placeholder="Busca por nombre o teléfono" autocomplete="off" style="width:100%; margin-top:8px;">
                <div class="rc-res" id="edRes"></div>
            </div>
            @error('customer_id')<div class="rc-err">{{ $message }}</div>@enderror

            <label class="st-etq" for="edContacto" style="margin-top:16px;">Contacto para avisos (opcional)</label>
            <select name="contacto_id" id="edContacto" style="width:100%;">
                <option value="">Sin contacto (avisos al correo del cliente)</option>
                @foreach ($contactos as $c)
                    <option value="{{ $c->id }}" data-c="1" @selected((string) $contactoSel === (string) $c->id)>{{ $c->nombre }}{{ $c->puesto ? ' · '.$c->puesto : '' }}{{ $c->correo ? ' · '.$c->correo : '' }}</option>
                @endforeach
                <option value="nuevo" @selected($contactoSel === 'nuevo')>+ Nuevo contacto</option>
            </select>
            <div class="rc-cto-res" id="edContactoRes" hidden>
                <span id="edContactoResTxt"></span>
                <button type="button" class="btn btn--ghost" id="edContactoEditar" style="padding:5px 12px; font-size:13px;">Editar</button>
            </div>
            <dialog class="st-dialog" id="edContactoDlg" aria-labelledby="edContactoDlgT">
                <div class="st-dialog-in">
                    <h3 id="edContactoDlgT">Nuevo contacto</h3>
                    <div class="rgrid-2">
                        <input type="text" name="contacto_nombre" placeholder="Nombre *" value="{{ old('contacto_nombre') }}" maxlength="160">
                        <input type="text" name="contacto_puesto" placeholder="Puesto (opcional)" value="{{ old('contacto_puesto') }}" maxlength="120">
                        <input type="text" name="contacto_telefono" placeholder="Teléfono" inputmode="tel" value="{{ old('contacto_telefono') }}" maxlength="20">
                        <input name="contacto_correo" type="email" placeholder="Correo" value="{{ old('contacto_correo') }}" maxlength="160">
                    </div>
                    <div class="st-dialog-acc">
                        <button type="button" class="btn btn--ghost" id="edContactoCancelar">Cancelar</button>
                        <button type="button" class="btn" id="edContactoOk">Usar este contacto</button>
                    </div>
                </div>
            </dialog>
        </x-ui.card>

        {{-- 2. Equipo --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>Equipo</h3></div>
            <div class="rgrid-2">
                <div>
                    <label class="st-etq" for="edTipo">Tipo de equipo</label>
                    <select name="equipment_type_id" id="edTipo" style="width:100%;">
                        <option value="">Otro (escríbelo)</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}" @selected($tipoSel === (string) $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="tipo" id="edTipoTexto" placeholder="Ej. Procesador de video" value="{{ $tipoTexto }}" maxlength="120" style="width:100%; margin-top:6px;" @if ($tipoSel !== '') hidden @endif>
                    @error('tipo')<div class="rc-err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="st-etq">Marca y modelo</label>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                        <input type="text" name="marca" placeholder="Marca" value="{{ old('marca', $eq?->marca) }}" maxlength="120">
                        <input type="text" name="modelo" placeholder="Modelo" value="{{ old('modelo', $eq?->modelo) }}" maxlength="120">
                    </div>
                </div>
                <div>
                    <label class="st-etq" for="edSerie">Número de serie</label>
                    <input type="text" name="serie" id="edSerie" placeholder="Vacío si no tiene serie visible" value="{{ old('serie', $eq?->serie) }}" maxlength="120" style="width:100%; text-transform:uppercase;">
                    @error('serie')<div class="rc-err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="st-etq" for="edInv">No. de inventario del cliente (si aplica)</label>
                    <input type="text" name="inventario_cliente" id="edInv" value="{{ old('inventario_cliente', $eq?->inventario_cliente) }}" maxlength="120" style="width:100%;">
                </div>
            </div>
        </x-ui.card>

        {{-- 3. Cómo llegó --}}
        <x-ui.card class="rc-sec">
            <div class="st-sec-cab"><h3>Cómo llegó</h3></div>
            <div class="et-opciones">
                <label class="et-opcion"><input type="radio" name="llegada" value="instalaciones" @checked($llegada === 'instalaciones')><span><b>En persona</b><small>Lo trajeron a nuestras instalaciones.</small></span></label>
                <label class="et-opcion"><input type="radio" name="llegada" value="paqueteria" @checked($llegada === 'paqueteria')><span><b>Por paquetería</b><small>Llegó con guía.</small></span></label>
            </div>
            <div class="rgrid-2 ed-paq" id="edPaq" style="margin-top:12px;" @if ($llegada !== 'paqueteria') hidden @endif>
                <input type="text" name="paqueteria_entrada" placeholder="Paquetería (DHL, Estafeta…)" value="{{ old('paqueteria_entrada', $o->paqueteria_entrada) }}" maxlength="80">
                <div>
                    <input type="text" name="guia_entrada" placeholder="Número de guía" value="{{ old('guia_entrada', $o->guia_entrada) }}" maxlength="80" style="width:100%; text-transform:uppercase;">
                    @error('guia_entrada')<div class="rc-err">{{ $message }}</div>@enderror
                </div>
            </div>

            <label class="st-etq" for="edFalla" style="margin-top:16px;">Falla que reporta el cliente</label>
            <textarea data-no-mayus name="falla_reportada" id="edFalla" rows="3" maxlength="3000" style="width:100%;">{{ old('falla_reportada', $o->falla_reportada) }}</textarea>
            @error('falla_reportada')<div class="rc-err">{{ $message }}</div>@enderror

            <label class="st-etq" for="edCond" style="margin-top:12px;">Condición física al llegar</label>
            <textarea data-no-mayus name="condicion_fisica" id="edCond" rows="2" maxlength="3000" style="width:100%;">{{ old('condicion_fisica', $o->condicion_fisica) }}</textarea>
            @error('condicion_fisica')<div class="rc-err">{{ $message }}</div>@enderror

            <span class="st-etq" style="margin-top:12px; display:block;">Accesorios que llegaron</span>
            <div class="rc-acc">
                @foreach (OS::ACCESORIOS as $clave => $texto)
                    <label class="rc-check"><input type="checkbox" name="accesorios[]" value="{{ $clave }}" @checked(in_array($clave, $marcados, true))> {{ $texto }}</label>
                @endforeach
            </div>
            <input type="text" name="accesorios_otros" placeholder="Otros accesorios (escríbelos)" value="{{ old('accesorios_otros', $acc['otros'] ?? '') }}" maxlength="300" style="width:100%; margin-top:8px;">

            <input type="hidden" name="acepta_cargo_diagnostico" value="0">
            <label class="rc-check" style="margin-top:14px;"><input type="checkbox" name="acepta_cargo_diagnostico" value="1" id="edCargo" @checked($cargo)> El cliente aceptó un cargo de diagnóstico si no aprueba la reparación</label>
            <div id="edCargoMonto" style="margin-top:8px; max-width:220px;" @if (! $cargo) hidden @endif>
                <input name="cargo_diagnostico" type="number" step="0.01" min="0" placeholder="Monto con IVA" value="{{ old('cargo_diagnostico', $o->cargo_diagnostico) }}" style="width:100%;">
                @error('cargo_diagnostico')<div class="rc-err">{{ $message }}</div>@enderror
            </div>
        </x-ui.card>

        <p class="st-sub" style="margin:0 0 12px;">Las fotos se agregan o se quitan desde la orden, en Evidencias.</p>

        <div class="rc-pie">
            <a href="{{ route('st.show', $o) }}" class="btn btn--ghost">Cancelar</a>
            <button type="submit" class="btn" id="edGuardar">Guardar cambios</button>
        </div>
    </form>

    <style>
        .rc { max-width:880px; margin:0 auto; }
        .rc-sec { margin-bottom:16px; }
        .rc-elegido { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border:1px solid var(--primary); border-radius:10px; background:var(--primary-soft); }
        .rc-res { display:grid; gap:4px; margin-top:6px; }
        .rc-res button { text-align:left; border:1px solid var(--border); background:var(--surface); border-radius:10px; padding:9px 12px; cursor:pointer; font:inherit; color:inherit; }
        .rc-res button:hover { border-color:var(--primary); }
        .rc-res button b { display:block; }
        .rc-check { display:flex; align-items:flex-start; gap:8px; font-size:13.5px; cursor:pointer; }
        .rc-acc { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:8px; }
        .rc-err { color:var(--danger); font-size:12.5px; margin-top:4px; }
        .rc-pie { display:flex; justify-content:flex-end; gap:8px; position:sticky; bottom:0; padding:12px 0; background:var(--bg, transparent); }
        .rc [hidden], .rc .ed-paq[hidden] { display:none !important; }
    </style>

    @push('scripts')
    <script>
    (function () {
        var R = { clientes: @json(route('st.clientes')), expediente: @json(route('st.expediente', ['cliente' => '__ID__'])) };
        var $ = function (id) { return document.getElementById(id); };
        var form = $('edForm');
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var avisar = function (m) { (window.showToast || function () {})(m, 'warn'); };

        /* ---------- Contacto (modal) ---------- */
        var sel = $('edContacto'), dlg = $('edContactoDlg'), previo = sel.value === 'nuevo' ? '' : sel.value;
        var campo = function (n) { return form.querySelector('[name="contacto_' + n + '"]'); };
        var opNueva = sel.querySelector('option[value="nuevo"]');
        function pintar() {
            var nombre = campo('nombre').value.trim(), listo = sel.value === 'nuevo' && nombre;
            $('edContactoRes').hidden = !listo;
            $('edContactoResTxt').textContent = listo ? [nombre, campo('puesto').value.trim(), campo('telefono').value.trim(), campo('correo').value.trim()].filter(Boolean).join(' · ') : '';
            opNueva.textContent = listo ? 'Nuevo contacto: ' + nombre : '+ Nuevo contacto';
        }
        function limpiar() { ['nombre', 'puesto', 'telefono', 'correo'].forEach(function (n) { campo(n).value = ''; }); }
        function abrir() { dlg.showModal(); setTimeout(function () { campo('nombre').focus(); }, 30); }
        function cancelar() {
            if (sel.value === 'nuevo' && !campo('nombre').value.trim()) { limpiar(); sel.value = previo; }
            if (dlg.open) dlg.close();
            pintar();
        }
        sel.addEventListener('change', function () {
            if (this.value === 'nuevo') { if (!campo('nombre').value.trim()) abrir(); }
            else { limpiar(); previo = this.value; }
            pintar();
        });
        $('edContactoEditar').addEventListener('click', abrir);
        $('edContactoCancelar').addEventListener('click', cancelar);
        dlg.addEventListener('cancel', function (e) { e.preventDefault(); cancelar(); });
        dlg.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('edContactoOk').click(); } });
        $('edContactoOk').addEventListener('click', function () {
            var correo = campo('correo');
            if (!campo('nombre').value.trim()) { campo('nombre').focus(); avisar('Escribe el nombre del contacto.'); return; }
            if (correo.value.trim() && !correo.checkValidity()) { correo.focus(); avisar('Revisa el correo del contacto.'); return; }
            if (!campo('telefono').value.trim() && !correo.value.trim()) { campo('telefono').focus(); avisar('Pon al menos un teléfono o un correo para avisarle.'); return; }
            dlg.close(); pintar();
        });
        pintar();

        /* ---------- Cambiar de cliente ---------- */
        var reloj = null;
        if ($('edCambiar')) $('edCambiar').addEventListener('click', function () {
            $('edBuscarCaja').hidden = false; $('edBuscar').focus();
        });
        if ($('edBuscar')) $('edBuscar').addEventListener('input', function () {
            clearTimeout(reloj);
            var q = this.value.trim();
            if (q.length < 2) { $('edRes').innerHTML = ''; return; }
            reloj = setTimeout(function () {
                fetch(R.clientes + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        $('edRes').innerHTML = d.clientes.length
                            ? d.clientes.map(function (c) { return '<button type="button" data-id="' + c.id + '" data-n="' + esc(c.nombre) + '"><b>' + esc(c.nombre) + '</b><span class="st-sub">' + esc(c.detalle) + '</span></button>'; }).join('')
                            : '<p class="st-sub" style="margin:6px 0;">No encontré clientes con eso.</p>';
                    });
            }, 250);
        });
        if ($('edRes')) $('edRes').addEventListener('click', function (e) {
            var b = e.target.closest('button[data-id]');
            if (!b) return;
            $('edCliente').value = b.dataset.id;
            $('edClienteNombre').value = b.dataset.n;
            $('edElegidoNombre').textContent = b.dataset.n;
            $('edBuscarCaja').hidden = true; $('edRes').innerHTML = ''; $('edBuscar').value = '';
            // Los contactos son del cliente: se cargan los del nuevo.
            fetch(R.expediente.replace('__ID__', b.dataset.id), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    sel.querySelectorAll('option[data-c]').forEach(function (o) { o.remove(); });
                    d.contactos.forEach(function (c) {
                        var o = new Option(c.nombre + (c.puesto ? ' · ' + c.puesto : '') + (c.correo ? ' · ' + c.correo : ''), c.id);
                        o.dataset.c = '1'; sel.insertBefore(o, opNueva);
                    });
                    if (sel.value !== 'nuevo') sel.value = '';
                    previo = sel.value === 'nuevo' ? '' : sel.value;
                    pintar();
                });
        });

        /* ---------- Equipo, llegada y cargo ---------- */
        $('edTipo').addEventListener('change', function () { $('edTipoTexto').hidden = this.value !== ''; });
        form.querySelectorAll('input[name="llegada"]').forEach(function (r) {
            r.addEventListener('change', function () { $('edPaq').hidden = form.llegada.value !== 'paqueteria'; });
        });
        $('edCargo').addEventListener('change', function () { $('edCargoMonto').hidden = !this.checked; });

        form.addEventListener('submit', function (e) {
            var falta = [];
            if (!$('edTipo').value && !$('edTipoTexto').value.trim()) falta.push('el tipo de equipo');
            if (form.llegada.value === 'paqueteria' && !form.guia_entrada.value.trim()) falta.push('la guía');
            if (!$('edFalla').value.trim()) falta.push('la falla reportada');
            if (!$('edCond').value.trim()) falta.push('la condición física');
            if (falta.length) { e.preventDefault(); avisar('Falta ' + falta.join(', ') + '.'); return; }
            if (sel.value === 'nuevo') sel.value = '';
            $('edGuardar').disabled = true; $('edGuardar').textContent = 'Guardando…';
        });
    })();
    </script>
    @endpush
@endsection
