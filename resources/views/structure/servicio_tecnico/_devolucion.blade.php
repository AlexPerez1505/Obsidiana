{{-- Venta y cobranza + devolución. El estado técnico, la entrega y el cobro van aparte. --}}
@php
    use App\Models\OrdenServicio as OSd;
    $enCierre = in_array($o->estado, [OSd::LISTA_DEVOLUCION, OSd::ENTREGADA], true);
    $venta = $o->ventaVigente();
    [$cobroTxt, $cobroTono] = $o->estadoCobro();
    $devol = app(\App\Services\ServicioTecnico\Devoluciones::class);
    [$renglones, $sub, $ivaP] = $enCierre && ! $venta && ! $o->sin_cargos ? $devol->conceptos($o) : [[], 0, 0];
    $faltaEntregar = $o->estado_entrega === 'pendiente' && $o->estado === OSd::LISTA_DEVOLUCION ? $devol->faltaParaEntregar($o, $user, true) : [];
    $money = fn ($n) => '$'.number_format((float) $n, 2);
@endphp

@if ($enCierre)
{{-- Venta y cobranza --}}
<x-ui.card style="margin-top:18px;" id="cobranza">
    <div class="st-sec-cab">
        <h3>Venta y cobranza</h3>
        <span class="badge badge--{{ $cobroTono }}">{{ $cobroTxt }}</span>
    </div>

    @if ($venta)
        <div class="st-datos">
            <div class="st-dato"><div class="k">Venta</div><div class="v">
                @can('ventas.ver')<a href="{{ route('commercial.ventas.show', $venta) }}">{{ $venta->folio }}</a>@else{{ $venta->folio }}@endcan</div></div>
            <div class="st-dato"><div class="k">Total</div><div class="v">{{ $money($venta->total) }}</div></div>
            <div class="st-dato"><div class="k">Cobrado</div><div class="v">{{ $money($venta->totalCobrado()) }}</div></div>
            <div class="st-dato"><div class="k">Saldo</div><div class="v" style="{{ $venta->saldo() > 0 ? 'color:var(--danger);' : '' }}">{{ $money($venta->saldo()) }}</div></div>
            <div class="st-dato"><div class="k">Condiciones</div><div class="v">{{ $o->credito_dias ? 'Crédito '.$o->credito_dias.' días' : 'Contado' }}</div></div>
            @if ($o->vence_cobro)<div class="st-dato"><div class="k">Vence</div><div class="v">{{ $o->vence_cobro->format('d/m/Y') }}</div></div>@endif
        </div>
        @if ($venta->cobros->isNotEmpty())
            <table class="st-tabla" style="margin-top:12px;">
                <thead><tr><th>Cobro</th><th>Fecha</th><th>Forma</th><th style="text-align:right;">Monto</th></tr></thead>
                <tbody>
                    @foreach ($venta->cobros as $cb)
                        <tr><td>{{ $cb->folio }}</td><td>{{ $cb->fecha?->format('d/m/Y') }}</td><td>{{ $cb->metodoLabel() }}</td><td style="text-align:right;">{{ $money($cb->monto) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="st-acciones" style="margin:14px 0 0;">
            <a href="{{ route('publico.venta.pdf', $venta->public_token) }}" target="_blank" rel="noopener" class="btn btn--ghost">Documento de venta</a>
            @can('cobranza.registrar')
                @if ($venta->saldo() > 0)
                    <a href="{{ route('commercial.ventas.cobros.index', $venta) }}?registrar=1" class="btn">Registrar cobro</a>
                @endif
            @endcan
        </div>
    @elseif ($o->sin_cargos)
        <p class="st-texto">Cerrada sin cargos. Motivo: {{ $o->motivo_sin_cargos }}</p>
    @else
        <p class="st-sub" style="margin:0 0 10px;">
            {{ $o->sin_reparar ? 'Se devuelve sin reparar: solo se cobra el cargo de diagnóstico que el cliente aceptó al dejar el equipo.' : 'La venta se arma con el presupuesto aprobado y los trabajos adicionales aprobados, sin volver a capturar.' }}
        </p>
        @if ($renglones)
            <table class="st-tabla">
                <thead><tr><th>Concepto</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Precio</th></tr></thead>
                <tbody>
                    @foreach ($renglones as $r)
                        <tr><td>{{ $r['nombre'] }}</td><td style="text-align:right;">{{ $r['cantidad'] }}</td><td style="text-align:right;">{{ $money($r['precio_unitario']) }}</td></tr>
                    @endforeach
                    <tr><td colspan="2" style="text-align:right;" class="st-sub">Subtotal {{ $money($sub) }} · IVA {{ $money($ivaP) }}</td><td style="text-align:right;"><b>{{ $money($sub + $ivaP) }}</b></td></tr>
                </tbody>
            </table>
        @else
            <x-ui.alert style="margin:0;">No hay cargos que cobrar{{ $o->sin_reparar ? ': no se acordó cargo de diagnóstico al recibir el equipo' : '' }}. Ciérrala sin cargos para poder devolver el equipo.</x-ui.alert>
        @endif

        @can('st.vender')
            <div class="st-acciones" style="margin:14px 0 0; align-items:center;">
                <button type="button" class="btn btn--ghost" data-abrir="dlgSinCargos">Cerrar sin cargos</button>
                @if ($renglones)
                    <form method="POST" action="{{ route('st.venta', $o) }}" style="display:flex; gap:8px; align-items:center;"
                          data-confirm="Se genera la venta por {{ $money($sub + $ivaP) }} con los conceptos aprobados. Si ya existe, se abre la misma: nunca se duplica." data-confirm-title="Generar venta" data-confirm-ok="Generar">
                        @csrf
                        <select name="credito_dias" style="width:auto;" aria-label="Condiciones de pago">
                            <option value="">De contado</option>
                            @foreach ([15, 30, 45, 60] as $d)<option value="{{ $d }}">Crédito {{ $d }} días</option>@endforeach
                        </select>
                        <button type="submit" class="btn">Generar venta</button>
                    </form>
                @endif
            </div>
            <dialog class="st-dialog" id="dlgSinCargos">
                <form method="POST" action="{{ route('st.sin_cargos', $o) }}">
                    @csrf
                    <h3>Cerrar sin cargos</h3>
                    <textarea data-no-mayus name="motivo" rows="3" maxlength="500" required placeholder="Por qué no se cobra (garantía, cortesía, sin cargo acordado…)."></textarea>
                    <div class="st-dialog-acc">
                        <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                        <button type="submit" class="btn">Cerrar sin cargos</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endif
</x-ui.card>

{{-- Devolución --}}
<x-ui.card style="margin-top:18px;" id="devolucion">
    <div class="st-sec-cab">
        <h3>Devolución</h3>
        <span class="badge {{ $o->estado_entrega === 'entregado' ? 'badge--ok' : ($o->estado_entrega === 'enviado' ? 'badge--info' : 'badge--plain') }}">{{ $o->estadoEntregaLabel() }}</span>
    </div>

    @if ($o->estado_entrega === 'pendiente')
        @if ($faltaEntregar)
            <p class="st-sub" style="margin:0 0 10px;">Para entregar falta: {{ implode(', ', $faltaEntregar) }}.</p>
        @endif
        @can('st.devolver')
            <form method="POST" action="{{ route('st.entregar', $o) }}" enctype="multipart/form-data" id="dvForm">
                @csrf
                <div class="et-opciones">
                    <label class="et-opcion"><input type="radio" name="modalidad" value="instalaciones" @checked($o->llegada !== 'paqueteria')><span><b>En instalaciones</b><small>Lo recoge el cliente: firma de quien recibe.</small></span></label>
                    <label class="et-opcion"><input type="radio" name="modalidad" value="paqueteria" @checked($o->llegada === 'paqueteria')><span><b>Por paquetería</b><small>Queda «Enviado» hasta confirmar que llegó.</small></span></label>
                </div>
                <div data-dv="instalaciones" style="margin-top:12px;">
                    <input type="text" name="recibe_nombre" maxlength="160" placeholder="Nombre de quien recibe" value="{{ $o->contacto?->nombre }}">
                    <span class="st-etq" style="margin-top:10px; display:block;">Firma de quien recibe</span>
                    <canvas class="vl-pad" height="140" id="dvPad"></canvas>
                    <input type="hidden" name="firma" id="dvFirma">
                    <a href="#" class="st-sub" id="dvLimpiar">Limpiar</a>
                    <div style="margin-top:8px;"><span class="st-etq">O acuse firmado escaneado</span><input type="file" name="acuse" accept="image/*,application/pdf"></div>
                </div>
                <div data-dv="paqueteria" class="rgrid-2" style="margin-top:12px;" hidden>
                    <input type="text" name="paqueteria" maxlength="80" placeholder="Paquetería (DHL, Estafeta…)" value="{{ $o->paqueteria_entrada }}">
                    <input type="text" name="guia" maxlength="80" placeholder="Número de guía" style="text-transform:uppercase;">
                    <div><span class="st-etq">Comprobante de envío (opcional)</span><input type="file" name="comprobante" accept="image/*,application/pdf"></div>
                </div>
                @if ($o->sin_reparar)
                    <div style="margin-top:12px;">
                        <span class="st-etq">Condición en que se devuelve (la ve el cliente)</span>
                        <textarea data-no-mayus name="condicion" rows="2" maxlength="2000" required style="width:100%;">{{ old('condicion', $o->condicion_devolucion ?: 'Sin reparar, igual que al recibirlo'.($o->condicion_fisica ? ': '.$o->condicion_fisica : '.')) }}</textarea>
                    </div>
                @endif
                @if ($o->saldo() > 0 && ! $o->credito_dias)
                    @can('st.entregar_con_saldo')
                        <label class="rc-check" style="margin-top:12px;"><input type="checkbox" name="con_saldo" value="1"> Autorizo entregar con saldo pendiente de {{ $money($o->saldo()) }}</label>
                    @endcan
                @endif
                <div class="st-acciones" style="margin:14px 0 0;">
                    <button type="submit" class="btn" @disabled($o->estado !== OSd::LISTA_DEVOLUCION)>Registrar entrega</button>
                </div>
            </form>
        @endcan
    @elseif ($o->estado_entrega === 'enviado')
        <div class="st-datos">
            <div class="st-dato"><div class="k">Paquetería</div><div class="v">{{ $o->paqueteria_salida }}</div></div>
            <div class="st-dato"><div class="k">Guía</div><div class="v">{{ $o->guia_salida }}</div></div>
            <div class="st-dato"><div class="k">Enviado</div><div class="v">{{ $o->enviada_en?->format('d/m/Y H:i') }}</div></div>
            @if ($o->comprobante_envio_path)<div class="st-dato"><div class="k">Comprobante</div><div class="v"><a href="{{ route('st.devolucion.archivo', [$o, 'comprobante']) }}" target="_blank" rel="noopener">Ver</a></div></div>@endif
        </div>
        @can('st.devolver')
            <form method="POST" action="{{ route('st.confirmar_entrega', $o) }}" enctype="multipart/form-data" class="st-privado" style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                @csrf
                <span class="st-sub">Acuse de la paquetería (opcional)</span>
                <input type="file" name="acuse" accept="image/*,application/pdf" style="flex:1; min-width:200px;">
                <button type="submit" class="btn">Confirmar que se entregó</button>
            </form>
        @endcan
    @else
        <div class="st-datos">
            <div class="st-dato"><div class="k">Cómo</div><div class="v">{{ $o->entrega_modalidad === 'paqueteria' ? 'Por paquetería · '.$o->paqueteria_salida.' · '.$o->guia_salida : 'En instalaciones' }}</div></div>
            <div class="st-dato"><div class="k">Entregado</div><div class="v">{{ $o->entregada_en?->format('d/m/Y H:i') }}</div></div>
            @if ($o->recibe_nombre)<div class="st-dato"><div class="k">Recibió</div><div class="v">{{ $o->recibe_nombre }}</div></div>@endif
            <div class="st-dato"><div class="k">Registró</div><div class="v"><x-ui.usuario :u="$o->entregadaPor" vacio="—" /></div></div>
        </div>
        @if ($o->sin_reparar && $o->condicion_devolucion)<div style="margin-top:12px;"><span class="st-etq">Condición en que se devolvió</span><p class="st-texto">{{ $o->condicion_devolucion }}</p></div>@endif
        @if ($o->entregada_con_saldo)<x-ui.alert style="margin:12px 0 0;">Se entregó con saldo pendiente{{ $o->credito_dias ? ' (crédito a '.$o->credito_dias.' días)' : '' }}.</x-ui.alert>@endif
        <div style="display:flex; gap:12px; align-items:center; margin-top:12px; flex-wrap:wrap;">
            @if ($o->recibe_firma_path)<img src="{{ route('st.devolucion.archivo', [$o, 'firma']) }}" alt="Firma de quien recibió" style="max-height:70px; border:1px solid var(--border); border-radius:8px; background:#fff;">@endif
            @if ($o->acuse_path)<a href="{{ route('st.devolucion.archivo', [$o, 'acuse']) }}" target="_blank" rel="noopener">Ver acuse</a>@endif
            @if ($o->comprobante_envio_path)<a href="{{ route('st.devolucion.archivo', [$o, 'comprobante']) }}" target="_blank" rel="noopener">Comprobante de envío</a>@endif
        </div>
    @endif
</x-ui.card>

@push('scripts')
<script>
(function () {
    var form = document.getElementById('dvForm');
    if (!form) return;
    function modo() {
        var m = form.modalidad.value;
        form.querySelectorAll('[data-dv]').forEach(function (b) { b.hidden = b.dataset.dv !== m; });
        if (m === 'instalaciones') ajustar();
    }
    form.querySelectorAll('[name=modalidad]').forEach(function (r) { r.addEventListener('change', modo); });

    var lienzo = document.getElementById('dvPad'), ctx = lienzo.getContext('2d'), on = false, trazos = 0;
    function ajustar() { var w = lienzo.clientWidth; if (w && lienzo.width !== w) { lienzo.width = w; ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.strokeStyle = '#111'; } }
    function pt(e) { var r = lienzo.getBoundingClientRect(), t = e.touches ? e.touches[0] : e; return { x: t.clientX - r.left, y: t.clientY - r.top }; }
    ['mousedown', 'touchstart'].forEach(function (ev) { lienzo.addEventListener(ev, function (e) { e.preventDefault(); ajustar(); on = true; var p = pt(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }, { passive: false }); });
    ['mousemove', 'touchmove'].forEach(function (ev) { lienzo.addEventListener(ev, function (e) { if (!on) return; e.preventDefault(); var p = pt(e); ctx.lineTo(p.x, p.y); ctx.stroke(); trazos++; }, { passive: false }); });
    ['mouseup', 'mouseleave', 'touchend'].forEach(function (ev) { lienzo.addEventListener(ev, function () { on = false; }); });
    document.getElementById('dvLimpiar').addEventListener('click', function (e) { e.preventDefault(); ctx.clearRect(0, 0, lienzo.width, lienzo.height); trazos = 0; });

    form.addEventListener('submit', function (e) {
        if (form.modalidad.value !== 'instalaciones') return;
        var acuse = form.querySelector('[name=acuse]').files.length;
        if (trazos >= 5) document.getElementById('dvFirma').value = lienzo.toDataURL('image/png');
        else if (!acuse) { e.preventDefault(); showToast('Pide la firma de quien recibe (o sube el acuse firmado).', 'warn'); }
    });
    modo();
})();
</script>
@endpush
@endif
