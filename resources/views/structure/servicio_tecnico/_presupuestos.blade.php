{{-- Presupuestos de la orden: base (con versiones) y trabajos adicionales. --}}
@php
    use App\Models\OrdenServicio as OSp;
    use App\Models\PresupuestoServicio as PS;
    use App\Models\PresupuestoConcepto as PC;
    use App\Models\PresupuestoDecision as PD;
    $lista = $o->presupuestos->sortByDesc('id');
    $puedePresupuestar = $user->can('st.presupuestar') && ! $o->sin_reparar;
    $hayBorradorBase = $lista->contains(fn ($p) => $p->tipo === 'base' && $p->editable());
    $hayBorradorAmp = $lista->contains(fn ($p) => $p->tipo === 'ampliacion' && $p->editable());
    $puedeBase = $puedePresupuestar && ! $hayBorradorBase && in_array($o->estado, [OSp::DIAGNOSTICO_PUBLICADO, OSp::ESPERANDO_DECISION], true);
    $puedeAmp = $puedePresupuestar && ! $hayBorradorAmp && in_array($o->estado, [OSp::EN_REPARACION, OSp::ESPERA_REFACCION], true);
    $mostrar = $lista->isNotEmpty() || $puedeBase;
    $money = fn ($n) => '$'.number_format((float) $n, 2);
@endphp

@if ($mostrar)
<x-ui.card style="margin-top:18px;" id="presupuesto">
    <div class="st-sec-cab">
        <h3>Presupuesto</h3>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            @if ($puedeBase)
                <form method="POST" action="{{ route('st.presupuestos.store', $o) }}">@csrf
                    <input type="hidden" name="tipo" value="base">
                    <button class="btn {{ $lista->isEmpty() ? '' : 'btn--ghost' }}" type="submit">{{ $lista->where('tipo', 'base')->isEmpty() ? 'Crear presupuesto' : 'Nueva versión' }}</button>
                </form>
            @endif
            @if ($puedeAmp)
                <form method="POST" action="{{ route('st.presupuestos.store', $o) }}">@csrf
                    <input type="hidden" name="tipo" value="ampliacion">
                    <button class="btn btn--ghost" type="submit">+ Trabajo adicional</button>
                </form>
            @endif
        </div>
    </div>

    @if ($lista->isEmpty())
        <p class="st-sub" style="margin:0;">Se arma con las refacciones del diagnóstico; revisa precios y envíalo al cliente.</p>
    @endif

    @foreach ($lista as $p)
        @php
            $dec = $p->decisiones->first();
            $cambiable = $p->estado === PS::APROBADO && ! $p->esAmpliacion() && $o->cancelable() && $user->can('st.registrar_decision');
            $puedeCambiar = $cambiable && $puedePresupuestar && in_array($o->estado, OSp::REPRESUPUESTABLES, true);
            // Ya respondido o sustituido: los conceptos quedan plegados.
            $plegarConceptos = ! in_array($p->estado, [PS::BORRADOR, PS::ENVIADO, PS::VENCIDO], true);
        @endphp
        <div class="ps" id="presupuesto-{{ $p->id }}">
            <div class="ps-cab">
                <div>
                    <b>{{ $p->esAmpliacion() ? 'Trabajo adicional' : 'Presupuesto' }} {{ $p->folio }}</b>
                    <span class="badge badge--{{ $p->estadoTono() }}" style="margin-left:6px;">{{ $p->estadoLabel() }}</span>
                    <span class="st-sub">
                        {{ $money($p->total) }}{{ $p->aplica_iva ? ' con IVA' : ' sin IVA' }}
                        @if ($p->vigencia_hasta) · vigente hasta {{ $p->vigencia_hasta->format('d/m/Y') }} @endif
                        @if ($p->plazo_dias) · {{ $p->plazo_dias }} días de trabajo @endif
                        @if ($p->enviado_en) · enviado {{ $p->enviado_en->format('d/m/Y H:i') }} @endif
                    </span>
                </div>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <a href="{{ route('st.presupuestos.pdf', [$o, $p]) }}" target="_blank" rel="noopener" class="btn btn--ghost" style="font-size:12.5px;">PDF</a>
                    @if (in_array($p->estado, [PS::ENVIADO, PS::VENCIDO], true) && ! $dec && $puedePresupuestar)
                        <form method="POST" action="{{ route('st.presupuestos.reabrir', [$o, $p]) }}" style="margin:0;"
                              data-confirm="{{ $p->folio }} regresa a borrador para que corrijas todo (conceptos, precios, envío, IVA, vigencia y condiciones). Mientras tanto el cliente no podrá responderlo; al guardarlo y enviarlo le llega de nuevo."
                              data-confirm-title="Editar presupuesto" data-confirm-ok="Editar">
                            @csrf
                            <button type="submit" class="btn btn--ghost" style="font-size:12.5px;">Editar presupuesto</button>
                        </form>
                    @endif
                    @if ($p->respondible() && $user->can('st.registrar_decision'))
                        <button type="button" class="btn btn--ghost" style="font-size:12.5px;" data-abrir="dlgDecision{{ $p->id }}">Registrar decisión</button>
                    @endif
                    @if ($puedeCambiar)
                        <button type="button" class="btn btn--ghost" style="font-size:12.5px;" data-abrir="dlgCambiar{{ $p->id }}" data-accion="editar">Editar presupuesto</button>
                    @endif
                    @if ($cambiable)
                        <button type="button" class="btn btn--ghost" style="font-size:12.5px;" data-abrir="dlgCambiar{{ $p->id }}" data-accion="cancelar">Ya no quiere la reparación</button>
                    @endif
                </div>
            </div>

            @if ($dec)
                <div class="st-siguiente" style="border-left-color:{{ $dec->decision === 'aprobado' ? 'var(--green)' : 'var(--danger)' }}; margin-top:10px;">
                    <b>{{ $dec->decisionLabel() }} por {{ $dec->nombre }} · {{ $dec->created_at?->format('d/m/Y H:i') }}</b>
                    {{ $dec->canalLabel() }}{{ $dec->capturista ? ' · registrado por '.$dec->capturista->name : '' }}
                    @if ($dec->motivo)<br>Motivo: {{ $dec->motivo }}@endif
                    @if ($dec->evidencia_path)<br><a href="{{ route('st.decisiones.evidencia', [$o, $dec]) }}" target="_blank" rel="noopener">Ver evidencia</a>@endif
                    @foreach ($p->decisiones->skip(1) as $antes)<br><span class="st-sub">Antes: {{ mb_strtolower($antes->decisionLabel()) }} por {{ $antes->nombre }} · {{ $antes->created_at?->format('d/m/Y H:i') }}@if ($antes->evidencia_path) · <a href="{{ route('st.decisiones.evidencia', [$o, $antes]) }}" target="_blank" rel="noopener">evidencia</a>@endif</span>@endforeach
                </div>
            @endif

            @if ($p->editable() && $puedePresupuestar)
                @php
                    // El envío no va como renglón: tiene su propio campo abajo.
                    $filas = old('conceptos', $p->conceptos->where('categoria', '!=', 'flete')->map(fn ($c) => $c->only(['categoria', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'refaccion_id']))->values()->all()) ?: [['categoria' => 'mano_obra', 'descripcion' => '', 'cantidad' => 1, 'precio_unitario' => 0]];
                    $envioActual = old('envio', (float) $p->conceptos->where('categoria', 'flete')->sum('importe') ?: null);
                @endphp
                <form method="POST" action="{{ route('st.presupuestos.update', [$o, $p]) }}" class="ps-form" data-ps>
                    @csrf @method('PUT')
                    <table class="st-tabla ps-tabla">
                        <thead><tr><th style="width:140px;">Concepto</th><th>Descripción</th><th style="width:90px;">Cant.</th><th style="width:150px;">Precio unit.</th>
                            <th style="width:120px; text-align:right;">Importe</th><th style="width:40px;"></th></tr></thead>
                        <tbody data-ps-filas>
                            @foreach ($filas as $i => $c)
                                <tr class="st-fila-edit-ps">
                                    <td><select name="conceptos[{{ $i }}][categoria]">@foreach (\Illuminate\Support\Arr::except(PC::CATEGORIAS, ['flete']) as $k => $t)<option value="{{ $k }}" @selected(($c['categoria'] ?? 'otro') === $k)>{{ $t }}</option>@endforeach</select></td>
                                    <td><input type="text" name="conceptos[{{ $i }}][descripcion]" value="{{ $c['descripcion'] ?? '' }}" maxlength="255" list="psCatalogo" data-ps-desc data-no-mayus>
                                        <input type="hidden" name="conceptos[{{ $i }}][refaccion_id]" value="{{ $c['refaccion_id'] ?? '' }}" data-ps-ref></td>
                                    <td><input type="number" step="0.01" min="0.01" name="conceptos[{{ $i }}][cantidad]" value="{{ (float) ($c['cantidad'] ?? 1) }}" data-ps-cant></td>
                                    {{-- Sin 0 de entrada: el campo queda vacío para escribir el precio. --}}
                                    <td><input type="number" step="0.01" min="0" name="conceptos[{{ $i }}][precio_unitario]" value="{{ (float) ($c['precio_unitario'] ?? 0) > 0 ? (float) $c['precio_unitario'] : '' }}" placeholder="$0.00" data-ps-precio>
                                        {{-- El costo interno ya no se captura aquí, pero se conserva el que traía. --}}
                                        @if ($verCostos)<input type="hidden" name="conceptos[{{ $i }}][costo_unitario]" value="{{ $c['costo_unitario'] ?? '' }}">@endif</td>
                                    <td style="text-align:right;" data-ps-importe>—</td>
                                    <td><button type="button" class="st-quitar" data-ps-quitar aria-label="Quitar">×</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn--ghost" data-ps-agregar style="margin-top:8px; font-size:12.5px;">+ Concepto</button>

                    <div class="ps-totales">
                        <label class="ps-envio">Envío <small>(opcional)</small>
                            <input type="number" step="0.01" min="0" name="envio" value="{{ $envioActual }}" placeholder="$0.00" data-ps-envio>
                        </label>
                        <label class="rc-check" style="margin:0;"><input type="checkbox" name="aplica_iva" value="1" data-ps-iva @checked(old('aplica_iva', $p->aplica_iva))> Agregar IVA (16 %)</label>
                        <div>Subtotal <b data-ps-sub>—</b></div>
                        <div>IVA <b data-ps-ivam>—</b></div>
                        <div class="ps-total">Total <b data-ps-total>—</b></div>
                    </div>

                    <div class="rgrid-2" style="margin-top:12px;">
                        <div><span class="st-etq">Vigente hasta</span><input type="date" name="vigencia_hasta" value="{{ old('vigencia_hasta', $p->vigencia_hasta?->format('Y-m-d')) }}" required></div>
                        <div><span class="st-etq">Plazo estimado de trabajo (días)</span><input type="number" min="1" max="365" name="plazo_dias" value="{{ old('plazo_dias', $p->plazo_dias) }}"></div>
                    </div>
                    <span class="st-etq" style="margin-top:12px; display:block;">Condiciones (las ve el cliente)</span>
                    <textarea data-no-mayus name="condiciones" rows="3" maxlength="5000">{{ old('condiciones', $p->condiciones) }}</textarea>
                    <span class="st-etq" style="margin-top:12px; display:block;">Nota para el cliente (opcional)</span>
                    <textarea data-no-mayus name="nota_cliente" rows="2" maxlength="2000" placeholder="{{ $p->esAmpliacion() ? 'Qué se encontró al reparar y por qué hace falta.' : 'Algo que deba saber antes de decidir.' }}">{{ old('nota_cliente', $p->nota_cliente) }}</textarea>

                    <div class="st-acciones" style="margin:14px 0 0;">
                        <button type="button" class="btn btn--ghost" style="color:var(--danger);" data-descartar="psDescartar{{ $p->id }}">Descartar</button>
                        <button type="submit" class="btn btn--ghost">Guardar borrador</button>
                        <button type="submit" class="btn" name="enviar" value="1" data-ps-enviar>Guardar y enviar al cliente</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('st.presupuestos.descartar', [$o, $p]) }}" id="psDescartar{{ $p->id }}" hidden
                      data-confirm="Se descarta el borrador {{ $p->folio }}. No lo ha visto el cliente." data-confirm-title="Descartar borrador" data-confirm-ok="Descartar" data-confirm-danger>@csrf</form>
            @else
                @if ($plegarConceptos)<details class="st-plegado" style="margin-top:10px;"><summary>Ver conceptos</summary>@endif
                <table class="st-tabla" style="margin-top:10px;">
                    <thead><tr><th>Concepto</th><th>Descripción</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Precio</th>
                        @if ($verCostos)<th style="text-align:right;">Costo</th>@endif<th style="text-align:right;">Importe</th></tr></thead>
                    <tbody>
                        @foreach ($p->conceptos as $c)
                            <tr><td>{{ $c->categoriaLabel() }}</td><td>{{ $c->descripcion }}</td>
                                <td style="text-align:right;">{{ rtrim(rtrim(number_format((float) $c->cantidad, 2), '0'), '.') }}</td>
                                <td style="text-align:right;">{{ $money($c->precio_unitario) }}</td>
                                @if ($verCostos)<td style="text-align:right;">{{ $c->costo_unitario !== null ? $money($c->costo_unitario) : '—' }}</td>@endif
                                <td style="text-align:right;">{{ $money($c->importe) }}</td></tr>
                        @endforeach
                        <tr><td colspan="{{ $verCostos ? 5 : 4 }}" style="text-align:right;" class="st-sub">Subtotal {{ $money($p->subtotal) }} · IVA {{ $money($p->iva) }}</td>
                            <td style="text-align:right;"><b>{{ $money($p->total) }}</b></td></tr>
                    </tbody>
                </table>
                @if ($plegarConceptos)</details>@endif
                @if ($p->estado === PS::VENCIDO)
                    <p class="st-sub" style="margin:8px 0 0;">Venció sin respuesta. Haz una versión nueva para que el cliente pueda decidir.</p>
                @endif
            @endif
        </div>

        @if ($cambiable)
            <dialog class="st-dialog" id="dlgCambiar{{ $p->id }}">
                <form method="POST" action="{{ route('st.presupuestos.cambiar_decision', [$o, $p]) }}" enctype="multipart/form-data">
                    @csrf
                    <h3>El cliente cambió de opinión · {{ $p->folio }}</h3>
                    <p class="st-sub" style="margin:0;">Ya lo había aprobado. La aprobación queda en el historial.</p>
                    <div class="et-opciones">
                        @if ($puedeCambiar)
                            <label class="et-opcion"><input type="radio" name="accion" value="editar" required><span><b>Editar presupuesto</b><small>Quiere cambios: se corrige y lo vuelve a aprobar</small></span></label>
                        @endif
                        <label class="et-opcion"><input type="radio" name="accion" value="cancelar" required><span><b>Cancelar reparación</b><small>Ya no la quiere: termina y solo se devuelve</small></span></label>
                    </div>
                    <div><label class="st-etq" for="psPidio{{ $p->id }}">Quién lo pidió</label><input type="text" id="psPidio{{ $p->id }}" name="nombre" maxlength="160" required placeholder="Nombre del doctor o de quien respondió" value="{{ $o->contacto?->nombre ?: ($o->customer ? $o->clienteTexto() : '') }}"></div>
                    <select name="canal" required data-canal-evidencia="{{ implode(',', PD::CON_EVIDENCIA) }}">
                        @foreach (PD::CANALES as $k => $t)
                            @continue($k === 'portal')
                            <option value="{{ $k }}">{{ $t }}</option>
                        @endforeach
                    </select>
                    <textarea data-no-mayus name="motivo" rows="2" minlength="5" maxlength="1000" required placeholder="Motivo (lo ve el cliente)"></textarea>
                    <div data-evidencia hidden><span class="st-etq">Captura del mensaje o correo (opcional)</span><input type="file" name="evidencia" disabled accept="image/*,application/pdf,.eml,.msg,.txt"></div>
                    @if ($o->refaccionesDeInventario()->isNotEmpty())
                        <label class="rc-check"><input type="checkbox" name="regresar_refacciones" value="1" checked> Si se cancela, regresar al inventario: {{ $o->refaccionesDeInventario()->map(fn ($t) => (int) $t->cantidad.' × '.$t->descripcion)->implode(', ') }}. Desmárcalo si se quedó instalado.</label>
                    @endif
                    <div class="st-dialog-acc">
                        <button type="button" class="btn btn--ghost" data-cerrar>Volver</button>
                        <button type="submit" class="btn">Guardar</button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($p->respondible() && $user->can('st.registrar_decision'))
            <dialog class="st-dialog" id="dlgDecision{{ $p->id }}">
                <form method="POST" action="{{ route('st.presupuestos.decision', [$o, $p]) }}" enctype="multipart/form-data">
                    @csrf
                    <h3>Registrar decisión · {{ $p->folio }}</h3>
                    <p class="st-sub" style="margin:0;">Úsalo cuando el cliente autorizó por otro canal. Queda en la bitácora con tu nombre.</p>
                    <div class="et-opciones">
                        <label class="et-opcion"><input type="radio" name="decision" value="aprobado" required><span><b>Aprobó</b><small>{{ $money($p->total) }}</small></span></label>
                        <label class="et-opcion"><input type="radio" name="decision" value="rechazado"><span><b>Rechazó</b><small>{{ $p->esAmpliacion() ? 'Sigue solo lo ya autorizado' : 'Termina el proceso; solo se devuelve' }}</small></span></label>
                    </div>
                    <div><label class="st-etq" for="psQuien{{ $p->id }}">Quién respondió</label><input type="text" id="psQuien{{ $p->id }}" name="nombre" maxlength="160" required placeholder="Nombre del doctor o de quien respondió" value="{{ $o->contacto?->nombre ?: ($o->customer ? $o->clienteTexto() : '') }}"></div>
                    <select name="canal" required data-canal-evidencia="{{ implode(',', PD::CON_EVIDENCIA) }}">
                        @foreach (PD::CANALES as $k => $t)
                            @continue($k === 'portal')
                            <option value="{{ $k }}">{{ $t }}</option>
                        @endforeach
                    </select>
                    <textarea data-no-mayus name="motivo" rows="2" maxlength="2000" placeholder="Comentario (obligatorio si rechazó)"></textarea>
                    <div data-evidencia hidden><span class="st-etq">Captura del mensaje o correo (opcional)</span><input type="file" name="evidencia" disabled accept="image/*,application/pdf,.eml,.msg,.txt"></div>
                    <div class="st-dialog-acc">
                        <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                        <button type="submit" class="btn">Registrar</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endforeach

    <datalist id="psCatalogo">
        @foreach ($refacciones as $r)<option value="{{ $r->name }}" data-id="{{ $r->id }}" data-precio="{{ (float) $r->price }}"></option>@endforeach
    </datalist>
</x-ui.card>

<style>
    .ps { border:1px solid var(--border); border-radius:12px; padding:14px; }
    .ps + .ps { margin-top:12px; }
    .ps-cab { display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:flex-start; }
    .ps-cab .st-sub { margin-top:4px; }
    .ps-form { margin-top:12px; }
    .ps-tabla td { padding:6px 6px; }
    .ps-tabla td:nth-child(2) { min-width:280px; }
    .ps-tabla input, .ps-tabla select { padding:7px 8px; font-size:13px; }
    .ps-totales { display:flex; flex-wrap:wrap; gap:18px; justify-content:flex-end; align-items:center; margin-top:12px; font-size:13.5px; }
    .ps-envio { display:flex; align-items:center; gap:8px; margin:0; font-weight:600; } .ps-envio small { color:var(--muted); font-weight:500; }
    .ps-envio input { width:120px; margin:0; }
    .ps-total { font-size:16px; }
    .rc-check { display:flex; align-items:center; gap:8px; font-size:13.5px; cursor:pointer; font-weight:500; }
</style>

@push('scripts')
<script>
(function () {
    var money = function (n) { return '$' + (Math.round(n * 100) / 100).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var catalogo = {};
    document.querySelectorAll('#psCatalogo option').forEach(function (o) { catalogo[o.value] = { id: o.dataset.id, precio: parseFloat(o.dataset.precio || 0) }; });

    document.querySelectorAll('[data-ps]').forEach(function (form) {
        var cuerpo = form.querySelector('[data-ps-filas]');
        function calcular() {
            var sub = 0;
            cuerpo.querySelectorAll('tr').forEach(function (tr) {
                var imp = (parseFloat(tr.querySelector('[data-ps-cant]').value) || 0) * (parseFloat(tr.querySelector('[data-ps-precio]').value) || 0);
                tr.querySelector('[data-ps-importe]').textContent = money(imp);
                sub += imp;
            });
            sub += parseFloat(form.querySelector('[data-ps-envio]').value) || 0;
            var iva = form.querySelector('[data-ps-iva]').checked ? sub * 0.16 : 0;
            form.querySelector('[data-ps-sub]').textContent = money(sub);
            form.querySelector('[data-ps-ivam]').textContent = money(iva);
            form.querySelector('[data-ps-total]').textContent = money(sub + iva);
            return sub + iva;
        }
        form.addEventListener('input', function (e) {
            if (e.target.matches('[data-ps-desc]')) {
                var r = catalogo[e.target.value], tr = e.target.closest('tr');
                tr.querySelector('[data-ps-ref]').value = r ? r.id : '';
                if (r) {
                    tr.querySelector('select').value = 'refaccion';
                    var precio = tr.querySelector('[data-ps-precio]');
                    if (!parseFloat(precio.value)) precio.value = r.precio;
                }
            }
            calcular();
        });
        form.addEventListener('change', calcular);
        form.querySelector('[data-ps-agregar]').addEventListener('click', function () {
            var base = cuerpo.lastElementChild, nueva = base.cloneNode(true), n = cuerpo.children.length;
            nueva.querySelectorAll('input, select').forEach(function (el) {
                el.name = el.name.replace(/\[\d+\]/, '[' + n + ']');
                if (el.tagName === 'SELECT') el.value = 'otro';
                else el.value = el.matches('[data-ps-cant]') ? 1 : '';
            });
            cuerpo.appendChild(nueva); calcular();
            nueva.querySelector('[data-ps-desc]').focus();
        });
        cuerpo.addEventListener('click', function (e) {
            if (!e.target.closest('[data-ps-quitar]')) return;
            var tr = e.target.closest('tr');
            if (cuerpo.children.length > 1) tr.remove(); else tr.querySelectorAll('input').forEach(function (el) { el.value = el.matches('[data-ps-cant]') ? 1 : ''; });
            calcular();
        });
        var enviar = form.querySelector('[data-ps-enviar]');
        enviar.addEventListener('click', function (e) {
            if (enviar.dataset.ok === '1') return;
            e.preventDefault();
            var total = calcular();
            if (total <= 0) { showToast('El presupuesto no tiene importe: revisa los precios.', 'warn'); return; }
            confirmModal({ title: 'Enviar al cliente', message: 'El cliente recibirá el presupuesto por ' + money(total) + ' y podrá aprobarlo o rechazarlo desde su liga. Ya no se podrá editar: para cambiarlo habrá que hacer una versión nueva.', confirmText: 'Enviar' })
                .then(function (ok) { if (ok) { enviar.dataset.ok = '1'; enviar.click(); } });
        });
        calcular();
    });

    document.querySelectorAll('[data-descartar]').forEach(function (b) {
        b.addEventListener('click', function () { document.getElementById(b.dataset.descartar).requestSubmit(); });
    });
})();
</script>
@endpush
@endif

<script>
    // De una llamada o en persona no hay archivo que subir: solo se ofrece (opcional) por WhatsApp o correo.
    if (!window.psCanalListo) {
        window.psCanalListo = true;
        document.addEventListener('change', function (e) {
            var canal = e.target.closest && e.target.closest('[data-canal-evidencia]');
            if (!canal) return;
            var caja = canal.form.querySelector('[data-evidencia]');
            var pide = canal.dataset.canalEvidencia.split(',').indexOf(canal.value) !== -1;
            caja.hidden = !pide;
            caja.querySelector('input').disabled = !pide;
        });
    }
</script>
