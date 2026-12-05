{{-- Cotejo de salida: lo vendido junto a lo que almacén entrega, renglón por
     renglón, para que quien da la salida revise antes de firmar. --}}
@php
    $emp = config('medibuy.empresa');
    $con = config('medibuy.contacto');
    $logoUri = \App\Support\LogoPdf::dataUri();

    $venta = $orden->venta;
    $cliente = trim(($venta?->customer?->nombre ?? '') . ' ' . ($venta?->customer?->apellido ?? '')) ?: '—';
    $todoCuadra = $cotejo['revisar'] === 0 && $cotejo['filas']->isNotEmpty();
    $ventaCancelada = $venta && $venta->estado === 'cancelada';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 92px 44px 58px; }

        * { font-family: Helvetica, Arial, sans-serif; }
        body { margin: 0; color: #3d4450; font-size: 9.5px; line-height: 1.5; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .r { text-align: right; }
        .c { text-align: center; }

        .head { position: fixed; top: -80px; left: 0; right: 0; height: 62px; }
        .head td { vertical-align: middle; }
        .head img { height: 40px; }
        .head .tipo { color: #1a1d23; font-size: 12px; font-weight: bold; }
        .head .meta { margin-top: 2px; color: #a8aeb8; font-size: 8.5px; }

        .pie { position: fixed; bottom: -46px; left: 0; right: 0; height: 40px; padding-top: 9px; border-top: 1px solid #ededf0; }
        .pie td { font-size: 8px; color: #a8aeb8; line-height: 1.5; }
        .pie .quien { color: #6b7280; font-weight: bold; }
        .pag:after { content: counter(page); }

        h1.t { margin: 0 0 3px; color: #1a1d23; font-size: 20px; font-weight: bold; letter-spacing: -.4px; }
        .sub { margin: 0 0 16px; color: #a8aeb8; font-size: 9.5px; }

        .rot { margin: 0 0 7px; color: #a8aeb8; font-size: 7.5px; font-weight: bold; letter-spacing: 1.6px; text-transform: uppercase; }
        .par td { padding: 0 0 2px; font-size: 9.5px; }
        .par .k { width: 70px; color: #a8aeb8; }
        .par .v { color: #4b5563; }
        .destinatario { margin: 0 0 3px; color: #1a1d23; font-size: 12.5px; font-weight: bold; }

        /* Cifras de arriba */
        .cifras { margin-top: 18px; }
        .cifras td { width: 25%; padding: 10px 12px; border: 1px solid #ededf0; }
        .cifras .num { color: #1a1d23; font-size: 17px; font-weight: bold; letter-spacing: -.3px; }
        .cifras .lab { color: #a8aeb8; font-size: 7.5px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; }
        .cifras td.bien { background: #f1faf4; border-color: #cdebd7; }
        .cifras td.bien .num { color: #1f7a3f; }
        .cifras td.mal { background: #fdf3f2; border-color: #f6d4d0; }
        .cifras td.mal .num { color: #b42318; }

        .aviso-venta { margin-top: 12px; padding: 8px 12px; background: #fdf3f2; color: #b42318; font-size: 9.5px; font-weight: bold; }

        /* Cada partida */
        .partida { margin-top: 16px; border: 1px solid #ededf0; page-break-inside: avoid; }
        .partida .cab td { padding: 8px 12px; background: #f7f8fa; border-bottom: 1px solid #ededf0; vertical-align: middle; }
        .partida .cab .n { color: #1a1d23; font-size: 11px; font-weight: bold; }
        .partida .cab .d { color: #a8aeb8; font-size: 8.5px; }
        .pill { display: inline-block; padding: 2px 9px; border-radius: 9px; font-size: 7.5px; font-weight: bold; letter-spacing: .8px; text-transform: uppercase; }
        .pill.ok { background: #e6f6ec; color: #1f7a3f; }
        .pill.mal { background: #fde8e8; color: #b42318; }

        .lados td.lado { width: 50%; padding: 10px 12px; }
        .lados td.lado + td.lado { border-left: 1px solid #ededf0; }
        .grande { color: #1a1d23; font-size: 15px; font-weight: bold; }
        .grande small { color: #a8aeb8; font-size: 8.5px; font-weight: normal; }
        .lista { margin: 6px 0 0; padding: 0; }
        .lista div { padding: 2px 0; color: #4b5563; }
        .mute { color: #a8aeb8; }
        .serie { color: #1a1d23; font-weight: bold; letter-spacing: .3px; }

        .piezas { margin-top: 6px; }
        .piezas th { padding: 4px 4px; border-bottom: 1px solid #1a1d23; color: #a8aeb8; font-size: 7px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; text-align: left; }
        .piezas td { padding: 5px 4px; border-bottom: 1px solid #f1f2f4; font-size: 9px; }
        .caja { display: inline-block; width: 9px; height: 9px; border: 1px solid #9aa1ac; border-radius: 2px; }

        .avisos { padding: 7px 12px; border-top: 1px solid #f6d4d0; background: #fdf3f2; color: #b42318; font-size: 9px; }
        .avisos div { padding: 1px 0; }
        .bien-linea { padding: 6px 12px; border-top: 1px solid #ededf0; color: #1f7a3f; font-size: 9px; }
        .revisado { padding: 6px 12px; border-top: 1px solid #ededf0; color: #6b7280; font-size: 8.5px; }
        .revisado td { vertical-align: middle; }
        .linea-obs { border-bottom: 1px solid #c9ced6; }

        .firmas { margin-top: 30px; page-break-inside: avoid; }
        .firmas td { width: 50%; text-align: center; padding: 0 18px; }
        .firmas .espacio { height: 52px; }
        .firmas .linea { border-top: 1px solid #c9ced6; padding-top: 6px; color: #1a1d23; font-size: 9.5px; font-weight: bold; }
        .firmas .rol { color: #a8aeb8; font-size: 8px; }

        .nota { margin-top: 14px; color: #a8aeb8; font-size: 8.5px; }
    </style>
</head>
<body>

<div class="head">
    <table>
        <tr>
            <td>
                @if ($logoUri)
                    <img src="{{ $logoUri }}" alt="{{ $emp['nombre'] }}">
                @else
                    <b>{{ $emp['nombre'] }}</b>
                @endif
            </td>
            <td class="r">
                <div class="tipo">Cotejo de salida {{ $orden->folio }}</div>
                <div class="meta">Venta {{ $venta?->folio ?? '—' }} · Impreso el {{ now()->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>
</div>

<div class="pie">
    <table>
        <tr>
            <td>
                @if ($con['nombre'])<span class="quien">{{ $con['nombre'] }}</span> · {{ $con['cargo'] }}<br>@endif
                @if ($con['telefono']){{ $con['telefono'] }}@endif
                @if ($con['correo']) · {{ $con['correo'] }}@endif
            </td>
            <td class="r">
                Venta contra salida · uso interno de almacén<br>
                Página <span class="pag"></span>
            </td>
        </tr>
    </table>
</div>

<h1 class="t">Cotejo de salida</h1>
<p class="sub">Lo que se vendió junto a lo que sale del almacén. Revisa cada partida contra el equipo físico antes de firmar la salida.</p>

<table>
    <tr>
        <td style="width:55%; padding-right:24px;">
            <p class="rot">Cliente</p>
            <div class="destinatario">{{ $cliente }}</div>
            <table class="par">
                @if ($venta?->customer?->telefono)
                    <tr><td class="k">Teléfono</td><td class="v">{{ $venta->customer->telefono }}</td></tr>
                @endif
                <tr><td class="k">Asesor</td><td class="v">{{ $venta?->seller?->name ?? '—' }}</td></tr>
            </table>
        </td>
        <td style="width:45%;">
            <p class="rot">Documentos</p>
            <table class="par">
                <tr><td class="k">Venta</td><td class="v">{{ $venta?->folio ?? '—' }} · {{ $venta?->created_at?->format('d/m/Y') }}</td></tr>
                <tr><td class="k">Salida</td><td class="v">{{ $orden->folio }} · {{ $orden->estadoLabel() }}</td></tr>
                <tr><td class="k">Prepara</td><td class="v">{{ $orden->asignadaA?->name ?? '—' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="cifras">
    <tr>
        <td><div class="num">{{ $cotejo['filas']->count() }}</div><div class="lab">Partidas vendidas</div></td>
        <td><div class="num">{{ $cotejo['piezas_vendidas'] }}</div><div class="lab">Piezas vendidas</div></td>
        <td class="{{ $cotejo['piezas_salen'] === $cotejo['piezas_vendidas'] ? '' : 'mal' }}"><div class="num">{{ $cotejo['piezas_salen'] }}</div><div class="lab">Piezas en la salida</div></td>
        <td class="{{ $todoCuadra ? 'bien' : 'mal' }}">
            <div class="num">{{ $todoCuadra ? 'Cuadra' : $cotejo['revisar'] }}</div>
            <div class="lab">{{ $todoCuadra ? 'Todo coincide' : ($cotejo['revisar'] === 1 ? 'Partida por revisar' : 'Partidas por revisar') }}</div>
        </td>
    </tr>
</table>

@if ($ventaCancelada)
    <div class="aviso-venta">La venta {{ $venta->folio }} está cancelada: este equipo no debe salir.</div>
@elseif (! $venta)
    <div class="aviso-venta">Esta salida ya no tiene una venta ligada: confirma con ventas antes de entregar.</div>
@endif

@foreach ($cotejo['filas'] as $i => $f)
    <div class="partida">
        <table class="cab">
            <tr>
                <td>
                    <div class="n"><span class="mute">{{ $i + 1 }}.</span>&nbsp; {{ $f['nombre'] }}@if ($f['vendido']->es_regalo) <span class="mute" style="font-weight:normal;">· regalo</span>@endif</div>
                    @if ($f['detalle'])<div class="d">{{ $f['detalle'] }}</div>@endif
                </td>
                <td class="r" style="width:90px;">
                    <span class="pill {{ $f['cuadra'] ? 'ok' : 'mal' }}">{{ $f['cuadra'] ? 'Cuadra' : 'Revisar' }}</span>
                </td>
            </tr>
        </table>

        <table class="lados">
            <tr>
                <td class="lado">
                    <p class="rot">Se vendió</p>
                    <div class="grande">{{ $f['cantidad'] }} <small>pieza(s)</small></div>
                    <div class="lista">
                        @forelse ($f['series_vendidas'] as $s)
                            <div>Serie <span class="serie">{{ $s }}</span></div>
                        @empty
                            <div class="mute">Sin serie escrita en la venta</div>
                        @endforelse
                        @foreach ($f['contenido'] as $c)
                            <div>{{ $c['cantidad'] }}× {{ trim($c['nombre'].' '.($c['marca'] ?? '').' '.($c['modelo'] ?? '')) }}</div>
                        @endforeach
                    </div>
                </td>
                <td class="lado">
                    <p class="rot">Sale del almacén</p>
                    <div class="grande">{{ $f['en_orden'] }} <small>pieza(s) en la orden</small></div>

                    @if ($f['piezas']->isNotEmpty())
                        <table class="piezas">
                            <thead>
                                <tr><th>Serie</th><th>Código</th><th>Notas</th><th class="c" style="width:28px;">Ok</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($f['piezas'] as $p)
                                    <tr>
                                        <td class="serie">{{ $p->no_serie ?: 'Sin serie' }}</td>
                                        <td class="mute">{{ $p->codigo ?: '—' }}</td>
                                        <td>
                                            @php
                                                $notas = collect([
                                                    $p->condicion ? ucfirst($p->condicion) : null,
                                                    $p->congress?->nombre ? 'Congreso '.$p->congress->nombre : null,
                                                ])->filter();
                                                $comps = $p->componentes;
                                            @endphp
                                            {{ $notas->implode(' · ') ?: '' }}
                                            @if ($comps->isNotEmpty())
                                                <div class="mute">Trae: {{ $comps->map(fn ($c) => $c->nombre.($c->no_serie ? ' ('.$c->no_serie.')' : '').($c->estado === 'por_llegar' ? ' — por llegar' : ''))->implode(', ') }}</div>
                                            @endif
                                        </td>
                                        <td class="c"><span class="caja"></span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @elseif ($f['control_por_pieza'])
                        <div class="lista"><div class="mute">Todavía no hay piezas apartadas para esta venta</div></div>
                    @else
                        <div class="lista">
                            @foreach ($f['partidas'] as $pa)
                                @if ($pa->no_series)<div>Series <span class="serie">{{ $pa->no_series }}</span></div>@endif
                            @endforeach
                            <div class="mute">Sin control por pieza: cuenta las piezas físicas</div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        @if ($f['cuadra'])
            <div class="bien-linea">Coincide la cantidad{{ $f['piezas']->isNotEmpty() ? ' y las series' : '' }} con lo vendido.</div>
        @else
            <div class="avisos">
                @foreach ($f['avisos'] as $a)<div>{{ $a }}</div>@endforeach
            </div>
        @endif

        <table class="revisado">
            <tr>
                <td style="width:120px;"><span class="caja"></span>&nbsp; Revisado en físico</td>
                <td style="width:70px;">Observaciones</td>
                <td class="linea-obs">&nbsp;</td>
            </tr>
        </table>
    </div>
@endforeach

@if ($cotejo['extras']->isNotEmpty())
    <div class="partida">
        <table class="cab">
            <tr>
                <td><div class="n">Sale pero no está en la venta</div><div class="d">Partidas de la orden sin renglón vendido: confirma con ventas.</div></td>
                <td class="r" style="width:90px;"><span class="pill mal">Revisar</span></td>
            </tr>
        </table>
        <table class="piezas" style="margin:0;">
            @foreach ($cotejo['extras'] as $x)
                <tr>
                    <td style="padding-left:12px;"><b>{{ $x->nombre }}</b>@if ($x->no_series) <span class="mute">· Series {{ $x->no_series }}</span>@endif</td>
                    <td class="r" style="padding-right:12px; width:80px;">{{ $x->cantidad }} pieza(s)</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if ($cotejo['filas']->isEmpty() && $cotejo['extras']->isEmpty())
    <p class="nota">La venta no tiene partidas que cotejar.</p>
@endif

<table class="firmas">
    <tr>
        <td>
            <div class="espacio"></div>
            <div class="linea">{{ $cotejo_por }}</div>
            <div class="rol">Cotejó lo vendido contra lo que sale</div>
        </td>
        <td>
            <div class="espacio"></div>
            <div class="linea">Nombre y firma</div>
            <div class="rol">Vo. Bo. de la salida</div>
        </td>
    </tr>
</table>

<p class="nota">Las series y cantidades salen del sistema al momento de imprimir. Si algo no coincide con el equipo físico, no lo entregues y avisa a ventas.</p>

</body>
</html>
