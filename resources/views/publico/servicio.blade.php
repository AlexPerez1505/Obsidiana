<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Privado por enlace: que no lo indexe ningún buscador. --}}
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $o->folio }} · Seguimiento de servicio · {{ config('medibuy.empresa.nombre') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#f5f7fa; --surface:#fff; --text:#333; --muted:#888; --border:#ebebeb; --primary:#007aff; --primary-soft:#eaf3ff;
                --green:#15803d; --green-soft:#e6f6ea; --amber:#b45309; --amber-soft:#fff3e8; --red:#dc2626; --red-soft:#ffebeb; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--bg); color:var(--text); font-family:Quicksand, system-ui, sans-serif; font-size:15px; line-height:1.5; }
        .pw { max-width:720px; margin:0 auto; padding:18px 14px 48px; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px 20px; margin-bottom:14px; }
        .head { display:flex; align-items:center; gap:12px; border-top:3px solid var(--primary); }
        .marca { font-weight:700; font-size:17px; }
        .marca small { display:block; color:var(--muted); font-size:10px; font-weight:500; letter-spacing:1.2px; text-transform:uppercase; }
        .folio { margin-left:auto; text-align:right; }
        .folio .t { color:var(--muted); font-size:10.5px; text-transform:uppercase; letter-spacing:1px; }
        .folio .n { color:var(--primary); font-size:18px; font-weight:700; }
        h1 { font-size:21px; margin:0; }
        h2 { font-size:15px; margin:0 0 12px; padding-bottom:10px; border-bottom:1px solid var(--border); }
        .sub { color:var(--muted); font-size:13px; }
        .chip { display:inline-block; padding:4px 12px; border-radius:999px; font-size:13px; font-weight:700; background:var(--primary-soft); color:var(--primary); }
        .chip.ok { background:var(--green-soft); color:var(--green); }
        .chip.warn { background:var(--amber-soft); color:var(--amber); }
        .chip.plain { background:#f1f2f4; color:var(--muted); }
        .sig { margin-top:14px; padding:12px 14px; border-radius:10px; background:var(--primary-soft); font-size:14px; }
        .sig b { display:block; font-size:12px; color:var(--primary); }
        .txt { white-space:pre-line; margin:0; }
        .k { color:var(--muted); font-size:12.5px; margin-top:12px; }
        .k:first-child { margin-top:0; }
        .docs a { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 14px; border:1px solid var(--border); border-radius:10px; color:inherit; text-decoration:none; font-weight:600; }
        .docs a + a { margin-top:8px; }
        .docs a span { color:var(--primary); font-size:13px; }
        .fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(96px, 1fr)); gap:8px; }
        .fotos a { display:block; border-radius:10px; overflow:hidden; border:1px solid var(--border); background:#fafafa; }
        .fotos img { display:block; width:100%; height:96px; object-fit:cover; }
        .fotos .doc { display:flex; align-items:center; justify-content:center; height:96px; font-size:12px; color:var(--muted); padding:6px; text-align:center; }
        .linea { list-style:none; margin:0; padding:0; }
        .linea li { position:relative; padding:0 0 16px 22px; }
        .linea li::before { content:""; position:absolute; left:4px; top:7px; width:9px; height:9px; border-radius:50%; background:var(--primary); }
        .linea li::after { content:""; position:absolute; left:8px; top:18px; bottom:0; width:1px; background:var(--border); }
        .linea li:last-child::after { display:none; }
        .linea li:not(:first-child)::before { background:#c9ced6; }
        .linea time { display:block; color:var(--muted); font-size:12.5px; }
        .aviso { border-radius:12px; padding:12px 14px; margin-bottom:14px; font-size:14px; }
        .aviso.ok { background:var(--green-soft); color:var(--green); }
        .aviso.mal { background:var(--red-soft); color:var(--red); }
        .pres { border:2px solid var(--primary); }
        .pres table { width:100%; border-collapse:collapse; font-size:14px; }
        .pres td { padding:8px 0; border-bottom:1px solid var(--border); vertical-align:top; }
        .pres td.r { text-align:right; white-space:nowrap; padding-left:10px; }
        .tot { display:flex; justify-content:space-between; padding-top:8px; }
        .tot.grande { font-size:19px; font-weight:700; }
        .btns { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:16px; }
        .btn { display:block; width:100%; padding:14px; border-radius:12px; border:1px solid var(--border); background:#fff; color:var(--text); font:inherit; font-weight:700; font-size:15px; text-align:center; cursor:pointer; text-decoration:none; }
        .btn.si { background:var(--green); border-color:var(--green); color:#fff; }
        .btn.no { color:var(--red); }
        .panel { margin-top:14px; display:grid; gap:10px; }
        .panel[hidden] { display:none; }
        input[type=text], textarea { width:100%; padding:12px; border:1px solid var(--border); border-radius:10px; font:inherit; font-size:15px; }
        .check { display:flex; gap:10px; align-items:flex-start; font-size:14px; }
        .check input { margin-top:4px; width:18px; height:18px; }
        .estado-p { font-size:12px; font-weight:700; padding:2px 9px; border-radius:999px; background:#f1f2f4; color:var(--muted); font-style:normal; }
        .pie { text-align:center; color:var(--muted); font-size:12.5px; margin-top:20px; }
    </style>
</head>
<body>
<div class="pw">
    <div class="card head">
        <div class="marca">{{ config('medibuy.empresa.nombre') }}<small>Servicio técnico</small></div>
        <div class="folio"><div class="t">Folio</div><div class="n">{{ $o->folio }}</div></div>
    </div>

    @if (session('status'))<div class="aviso ok">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="aviso mal">{{ $errors->first() }}</div>@endif

    <div class="card">
        <h1>{{ $o->equipo?->nombre() }}</h1>
        <div class="sub">{{ $o->equipo?->serie ? 'Serie '.$o->equipo->serie : 'Sin serie visible' }} · {{ trim(($o->customer->nombre ?? '').' '.($o->customer->apellido ?? '')) }}</div>
        <div style="margin-top:12px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="chip {{ $o->estadoTono() === 'info' ? '' : $o->estadoTono() }}">{{ $o->estadoCliente() }}</span>
            <span class="sub">Actualizado {{ ($o->actualizada_cliente_en ?? $o->updated_at)->format('d/m/Y H:i') }}</span>
        </div>
        @if ($o->cancelada())
            <div class="sig" style="background:#f1f2f4;"><b style="color:var(--muted);">Orden cancelada</b>{{ $o->motivo_cancelacion }}</div>
        @elseif ($o->siguientePasoCliente())
            <div class="sig"><b>Siguiente paso</b>{{ $o->siguientePasoCliente() }}</div>
        @endif
    </div>

    @if ($o->diagnostico_publicado_en)
        <div class="card">
            <h2>Diagnóstico</h2>
            <div class="k">Qué encontramos</div>
            <p class="txt">{{ $o->diagnostico_cliente }}</p>
            <div class="k">Qué proponemos hacer</div>
            <p class="txt">{{ $o->trabajo_sugerido }}</p>
        </div>
    @endif

    @if ($pendiente)
        @php $pp = $pendiente; @endphp
        <div class="card pres" id="presupuesto">
            <h2>{{ $pp->esAmpliacion() ? 'Trabajo adicional por autorizar' : 'Presupuesto por decidir' }} · {{ $pp->folio }}</h2>
            @if ($pp->nota_cliente)<p class="txt" style="margin:0 0 10px;">{{ $pp->nota_cliente }}</p>@endif
            <table>
                @foreach ($pp->conceptos as $c)
                    <tr><td>{{ $c->descripcion }}@if ((float) $c->cantidad != 1)<br><span class="sub">{{ rtrim(rtrim(number_format((float) $c->cantidad, 2), '0'), '.') }} × ${{ number_format((float) $c->precio_unitario, 2) }}</span>@endif</td>
                        <td class="r">${{ number_format((float) $c->importe, 2) }}</td></tr>
                @endforeach
            </table>
            <div class="tot sub"><span>Subtotal</span><span>${{ number_format((float) $pp->subtotal, 2) }}</span></div>
            @if ($pp->aplica_iva)<div class="tot sub"><span>IVA</span><span>${{ number_format((float) $pp->iva, 2) }}</span></div>@endif
            <div class="tot grande"><span>Total</span><span>${{ number_format((float) $pp->total, 2) }}</span></div>
            <p class="sub" style="margin:8px 0 0;">Vigente hasta el {{ $pp->vigencia_hasta?->format('d/m/Y') }}@if ($pp->plazo_dias) · Tiempo estimado: {{ $pp->plazo_dias }} días de trabajo @endif</p>
            @if ($pp->condiciones)<p class="sub txt" style="margin:8px 0 0;">{{ $pp->condiciones }}</p>@endif
            <p style="margin:10px 0 0;"><a href="{{ route('publico.servicio.presupuesto', [$o->public_token, $pp->id]) }}" target="_blank" rel="noopener" style="color:var(--primary); font-weight:700;">Descargar PDF</a></p>

            <div class="btns">
                <button type="button" class="btn si" data-panel="pnAprobar">Aprobar</button>
                <button type="button" class="btn no" data-panel="pnRechazar">Rechazar</button>
            </div>

            <form method="POST" action="{{ route('publico.servicio.decidir', [$o->public_token, $pp->id]) }}" class="panel" id="pnAprobar" hidden>
                @csrf
                <input type="hidden" name="decision" value="aprobado">
                <input type="text" name="nombre" maxlength="160" required placeholder="Tu nombre" value="{{ old('nombre', $o->contacto?->nombre) }}">
                <label class="check"><input type="checkbox" name="acepto" value="1" required> Acepto el {{ $pp->esAmpliacion() ? 'trabajo adicional' : 'presupuesto' }} por ${{ number_format((float) $pp->total, 2) }} y sus condiciones.</label>
                <button type="submit" class="btn si">Confirmar aprobación</button>
            </form>
            <form method="POST" action="{{ route('publico.servicio.decidir', [$o->public_token, $pp->id]) }}" class="panel" id="pnRechazar" hidden>
                @csrf
                <input type="hidden" name="decision" value="rechazado">
                <input type="text" name="nombre" maxlength="160" required placeholder="Tu nombre" value="{{ old('nombre', $o->contacto?->nombre) }}">
                <textarea name="motivo" rows="3" maxlength="2000" required placeholder="¿Por qué lo rechazas? Nos ayuda a mejorar.">{{ old('motivo') }}</textarea>
                <button type="submit" class="btn no">Confirmar rechazo</button>
                <p class="sub" style="margin:0;">{{ $pp->esAmpliacion() ? 'Seguiremos solo con el trabajo que ya autorizaste.' : 'Te devolveremos el equipo sin reparar.' }}@if (! $pp->esAmpliacion() && $o->acepta_cargo_diagnostico) Aplica el cargo de diagnóstico acordado al recibirlo: ${{ number_format((float) $o->cargo_diagnostico, 2) }}.@endif</p>
            </form>
        </div>
    @endif

    @if ($o->estado === \App\Models\OrdenServicio::LISTA_DEVOLUCION && $o->sin_reparar)
        <div class="card">
            <h2>Devolución sin reparar</h2>
            <div class="k">Motivo</div><p class="txt">{{ $o->motivo_sin_reparar }}</p>
            <div class="k">Condición en que se entrega</div><p class="txt">{{ $o->condicion_devolucion }}</p>
        </div>
    @endif

    @if ($o->estado_entrega !== 'pendiente')
        <div class="card">
            <h2>Entrega</h2>
            @if ($o->entrega_modalidad === 'paqueteria')
                <div class="k">Paquetería</div><p class="txt">{{ $o->paqueteria_salida }}</p>
                <div class="k">Guía</div><p class="txt" style="font-weight:700;">{{ $o->guia_salida }}</p>
                <div class="k">Enviado</div><p class="txt">{{ $o->enviada_en?->format('d/m/Y H:i') }}</p>
            @endif
            @if ($o->estado_entrega === 'entregado')
                <div class="k">Entregado</div><p class="txt">{{ $o->entregada_en?->format('d/m/Y H:i') }}{{ $o->recibe_nombre ? ' · Recibió '.$o->recibe_nombre : '' }}</p>
            @endif
            @if ($v = $o->ventaVigente())
                @if ($v->saldo() > 0)
                    <div class="k">Saldo pendiente</div><p class="txt" style="font-weight:700;">${{ number_format($v->saldo(), 2) }}{{ $o->vence_cobro ? ' · vence el '.$o->vence_cobro->format('d/m/Y') : '' }}</p>
                @else
                    <div class="k">Pago</div><p class="txt">Pagado. ¡Gracias!</p>
                @endif
            @endif
        </div>
    @endif

    <div class="card">
        <h2>Documentos</h2>
        <div class="docs">
            <a href="{{ route('publico.servicio.comprobante', $o->public_token) }}" target="_blank" rel="noopener">Comprobante de recepción <span>Descargar</span></a>
            @foreach ($enviados as $pe)
                <a href="{{ route('publico.servicio.presupuesto', [$o->public_token, $pe->id]) }}" target="_blank" rel="noopener">
                    {{ $pe->esAmpliacion() ? 'Trabajo adicional' : 'Presupuesto' }} {{ $pe->folio }}
                    <span><em class="estado-p">{{ ['enviado' => 'Por decidir', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', 'vencido' => 'Vencido', 'sustituido' => 'Reemplazado'][$pe->estado] ?? $pe->estado }}</em></span>
                </a>
            @endforeach
            @if ($v = $o->ventaVigente())
                <a href="{{ route('publico.venta.pdf', $v->public_token) }}" target="_blank" rel="noopener">Documento de venta {{ $v->folio }} <span>Descargar</span></a>
            @endif
            @if (in_array($o->estado, [\App\Models\OrdenServicio::LISTA_DEVOLUCION, \App\Models\OrdenServicio::ENTREGADA], true) && ! $o->sin_reparar)
                <a href="{{ route('publico.servicio.reporte', $o->public_token) }}" target="_blank" rel="noopener">Reporte de servicio <span>Descargar</span></a>
            @endif
        </div>
    </div>

    @if ($fotos->isNotEmpty())
        <div class="card">
            <h2>Fotos</h2>
            <div class="fotos">
                @foreach ($fotos as $f)
                    <a href="{{ route('publico.servicio.evidencia', [$o->public_token, $f->id]) }}" target="_blank" rel="noopener">
                        @if ($f->esImagen())
                            <img src="{{ route('publico.servicio.evidencia', [$o->public_token, $f->id]) }}" alt="" loading="lazy">
                        @else
                            <div class="doc">{{ $f->nombre }}</div>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card">
        <h2>Avance</h2>
        <ul class="linea">
            @foreach ($eventos as $ev)
                <li>{{ $ev->descripcion }}<time>{{ $ev->created_at?->format('d/m/Y H:i') }}</time></li>
            @endforeach
        </ul>
    </div>

    @if ($mismoEnvio->isNotEmpty())
        <div class="card">
            <h2>Llegaron en el mismo envío</h2>
            @foreach ($mismoEnvio as $h)
                <div style="padding:6px 0;"><a href="{{ $h->urlCliente() }}" style="color:var(--primary); font-weight:700;">{{ $h->folio }}</a> · {{ $h->equipo?->nombre() }} <span class="sub">({{ $h->estadoCliente() }})</span></div>
            @endforeach
        </div>
    @endif

    @php $con = config('medibuy.contacto'); @endphp
    <div class="pie">
        ¿Dudas? @if ($con['telefono'] ?? null)Llámanos al {{ $con['telefono'] }}@endif
        @if ($con['correo'] ?? null) · {{ $con['correo'] }}@endif
        <br>{{ config('medibuy.empresa.nombre') }}
    </div>
</div>
<script>
document.querySelectorAll('[data-panel]').forEach(function (b) {
    b.addEventListener('click', function () {
        document.querySelectorAll('.panel').forEach(function (p) { p.hidden = p.id !== b.dataset.panel; });
        document.getElementById(b.dataset.panel).querySelector('input[type=text]').focus();
    });
});
document.querySelectorAll('.panel').forEach(function (f) {
    f.addEventListener('submit', function () { var b = f.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Enviando…'; });
});
@if ($errors->any() && old('decision'))
    (document.getElementById(@json(old('decision') === 'aprobado' ? 'pnAprobar' : 'pnRechazar')) || {}).hidden = false;
@endif
</script>
</body>
</html>
