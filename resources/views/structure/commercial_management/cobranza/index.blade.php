@extends('structure.commercial_management.erp')

@section('title', 'Cobranza')

@section('erp_content')
    <x-ui.page-header title="Cobranza y ventas"
                      subtitle="Quién debe, quién está atrasado y cómo va el mes"
                      :back="route('commercial.ventas.index')" />

    {{-- Pagos por aprobar (solo aparece si hay alguno). --}}
    @if ($porAprobar->isNotEmpty())
        @include('structure.commercial_management.cobros._comprobantes', ['solicitudes' => $porAprobar])
    @endif

    {{-- ===================== Indicadores ===================== --}}
    @php
        // Gráficas chicas: mismos meses que la gráfica grande de abajo.
        $serieVendido = collect($porMes['meses'])->map(fn ($m) => ['mes' => $m['etiqueta'], 'valor' => $m['vendido']])->all();
        $serieCobrado = collect($porMes['meses'])->map(fn ($m) => ['mes' => $m['etiqueta'], 'valor' => $m['cobrado']])->all();
        $pctPorCobrar = \App\Support\KpiSerie::pct($resumen['por_cobrar'], $resumen['ventas_total']);
        $pctVencido = \App\Support\KpiSerie::pct($resumen['vencido'], $resumen['por_cobrar']);
        $urlTodas = request()->fullUrlWithQuery(['estado' => 'todas']);
    @endphp
    <div class="kpi-row">
        <x-ui.kpi :value="'$'.number_format($resumen['por_cobrar'], 2)" :label="'Por cobrar · '.$resumen['clientes_deben'].' venta(s) con saldo'"
                  color="amber" grafica="dona" :pct="$pctPorCobrar" leyenda="de lo vendido"
                  :href="request()->fullUrlWithQuery(['estado' => 'deben'])" :href-quitar="$urlTodas" :activo="$estado === 'deben'"
                  titulo="Ver solo las ventas con saldo pendiente">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="'$'.number_format($resumen['vencido'], 2)" :label="'Vencido · '.$resumen['clientes_atrasados'].' con atraso'"
                  color="danger" grafica="dona" :pct="$pctVencido" leyenda="de lo por cobrar"
                  :href="request()->fullUrlWithQuery(['estado' => 'atrasadas'])" :href-quitar="$urlTodas" :activo="$estado === 'atrasadas'"
                  titulo="Ver solo las ventas con pagos atrasados">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="'$'.number_format($resumen['ventas_mes'], 2)" :label="'Vendido este mes · '.$resumen['ventas_mes_cantidad'].' venta(s)'"
                  color="blue" grafica="barras" :serie="$serieVendido"
                  titulo="Monto vendido este mes; la gráfica es lo vendido por mes">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="'$'.number_format($resumen['cobrado_mes'], 2)" :label="'Cobrado este mes · de $'.number_format($resumen['cobrado_total'], 2).' histórico'"
                  color="green" grafica="barras" :serie="$serieCobrado"
                  titulo="Dinero cobrado este mes; la gráfica es lo cobrado por mes">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></x-slot:icon>
        </x-ui.kpi>
    </div>

    {{-- ===================== Gráficas ===================== --}}
    <div class="cg-graficas">
        <div class="erp-card pad">
            <div class="cg-head">
                <h3>Vendido y cobrado por mes</h3>
                <div class="cg-leyenda">
                    <span><i class="c-vendido"></i> Vendido</span>
                    <span><i class="c-cobrado"></i> Cobrado</span>
                </div>
            </div>

            @if ($porMes['maximo'] <= 0)
                <p class="cg-vacio">Todavía no hay ventas ni cobros que graficar.</p>
            @else
                <div class="cg-barras">
                    @foreach ($porMes['meses'] as $m)
                        @php
                            $hv = $porMes['maximo'] > 0 ? round(($m['vendido'] / $porMes['maximo']) * 100) : 0;
                            $hc = $porMes['maximo'] > 0 ? round(($m['cobrado'] / $porMes['maximo']) * 100) : 0;
                        @endphp
                        <div class="cg-mes" title="{{ $m['etiqueta'] }}: vendido ${{ number_format($m['vendido'], 2) }} · cobrado ${{ number_format($m['cobrado'], 2) }}">
                            <div class="par">
                                <span class="b c-vendido" style="height:{{ max($hv, $m['vendido'] > 0 ? 2 : 0) }}%"></span>
                                <span class="b c-cobrado" style="height:{{ max($hc, $m['cobrado'] > 0 ? 2 : 0) }}%"></span>
                            </div>
                            <span class="e">{{ $m['etiqueta'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="erp-card pad">
            <div class="cg-head"><h3>Asesores</h3></div>

            @if (empty($asesores['filas']))
                <p class="cg-vacio">Sin ventas registradas.</p>
            @else
                @foreach ($asesores['filas'] as $a)
                    @php $ancho = $asesores['maximo'] > 0 ? round(($a['monto'] / $asesores['maximo']) * 100) : 0; @endphp
                    <div class="cg-asesor">
                        <div class="cg-asesor-top">
                            <span class="n">{{ $a['nombre'] }}</span>
                            <span class="m">${{ number_format($a['monto'], 2) }}</span>
                        </div>
                        <div class="cg-riel">
                            <span class="v" style="width:{{ $ancho }}%"></span>
                            @if ($a['monto'] > 0)
                                <span class="c" style="width:{{ round(($a['cobrado'] / $asesores['maximo']) * 100) }}%"></span>
                            @endif
                        </div>
                        <div class="cg-asesor-pie">
                            {{ $a['ventas'] }} venta(s) · cobrado ${{ number_format($a['cobrado'], 2) }}
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- ===================== Filtros ===================== --}}
    <form method="GET" class="cg-filtros">
        <div class="cg-tabs">
            @foreach (['deben' => 'Con saldo', 'atrasadas' => 'Atrasadas', 'pagadas' => 'Pagadas', 'todas' => 'Todas'] as $valor => $texto)
                <a href="{{ request()->fullUrlWithQuery(['estado' => $valor]) }}"
                   class="cg-tab {{ $estado === $valor ? 'is-on' : '' }}">
                    {{ $texto }}
                    <span class="cg-num">{{ $conteos[$valor] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <input type="hidden" name="estado" value="{{ $estado }}">

        <div class="cg-busca">
            <input type="text" name="buscar" value="{{ $buscar }}" placeholder="Folio, cliente o asesor" autocomplete="off">
        </div>

        <select name="asesor" onchange="this.form.submit()">
            <option value="">Todos los asesores</option>
            @foreach ($listaAsesores as $a)
                <option value="{{ $a->id }}" @selected($asesorId === $a->id)>{{ $a->name }}</option>
            @endforeach
        </select>

        <button type="submit" class="erp-btn ghost sm">Buscar</button>
    </form>

    {{-- ===================== Lista ===================== --}}
    <div class="erp-card" style="padding:0; overflow-x:auto;">
        <table class="cg-tabla">
            <thead>
                <tr>
                    <th>Venta</th>
                    <th>Asesor</th>
                    <th class="r">Total</th>
                    <th class="r">Cobrado</th>
                    <th class="r">Saldo</th>
                    <th>Próximo pago</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($filas as $f)
                    <tr class="{{ $f['atrasada'] ? 'es-atrasada' : '' }}">
                        <td>
                            <div class="cg-id">
                                <div class="t">{{ $f['venta']->folio }}
                                    @if ($f['venta']->orden_servicio_id)
                                        @can('st.ver')<a href="{{ route('st.show', $f['venta']->orden_servicio_id) }}" class="s" title="Orden de servicio que originó el cargo">· Servicio</a>@else<span class="s">· Servicio</span>@endcan
                                    @endif
                                </div>
                                <div class="s">{{ $f['cliente'] }}</div>
                                @if (! empty($f['productos']))
                                    <div class="s">{{ $f['productos'] }}</div>
                                @endif
                            </div>
                        </td>
                        <td>{{ $f['asesor'] }}</td>
                        <td class="r">${{ number_format($f['total'], 2) }}</td>
                        <td class="r ok">${{ number_format($f['cobrado'], 2) }}</td>
                        <td class="r"><b>${{ number_format($f['saldo'], 2) }}</b></td>
                        <td>
                            @if ($f['proxima'])
                                {{ $f['proxima']->format('d/m/Y') }}
                                @if ($f['atrasada'])
                                    <div class="cg-atraso">{{ $f['dias_atraso'] }} día(s) de atraso</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="cg-chip es-{{ $f['atrasada'] ? 'vencido' : $f['estado'] }}">
                                {{ $f['atrasada'] ? 'Atrasada' : $f['venta']->estadoPagoLabel() }}
                            </span>
                            <div class="cg-riel chico">
                                <span class="v" style="width:{{ $f['avance'] }}%"></span>
                            </div>
                        </td>
                        <td class="r" style="white-space:nowrap;">
                            <a href="{{ route('commercial.ventas.cobros.index', $f['venta']) }}" class="cg-link">Cobranza</a>
                            <a href="{{ route('commercial.ventas.show', $f['venta']) }}" class="cg-link">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <span class="ico">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                </span>
                                <h3>Nada por aquí</h3>
                                <p>No hay ventas que coincidan con este filtro.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('structure.commercial_management.cobranza._estilos')
@endsection
