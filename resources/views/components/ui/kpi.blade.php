{{--
    Tarjeta de métrica del sistema: número + etiqueta + gráfica chica con datos reales.

    Al darle clic deja en la lista solo lo que dice la tarjeta:
      - filtro="[...]"  listado que filtra en el navegador (partials.tabla-filtrable):
            ['estado' => ['0']]               accesos rápidos .flt-tgl[data-f="estado"]
            ['desde' => 'Y-m-d', 'hasta' => …] rango de fechas
            ['checks' => ['etapa' => ['prospecto']]]  casillas data-f del panel
            ['buscar' => 'texto']             caja de búsqueda
        Otro clic en la misma tarjeta quita el filtro (lo hace public/js/panel.js).
      - href="…"        listado que filtra en el servidor (?estado=…). Con :activo="true"
        la tarjeta se marca y su enlace pasa a ser href-quitar (ver todo).
      - sin filtro ni href: tarjeta informativa, no se puede presionar.

    Gráficas (todas salen de KpiSerie o de cuentas reales de la pantalla):
      grafica="linea"  :serie="KpiSerie::mensual(..., acumulado: true)"
      grafica="barras" :serie="KpiSerie::mensual(...)"   (el último mes resaltado)
      grafica="dona"   :pct="35" leyenda-num="12" leyenda="activos"
--}}
@props([
    'value',
    'label',
    'color' => 'blue',
    'grafica' => null,
    'serie' => [],
    'pct' => 0,
    'leyendaNum' => null,
    'leyenda' => null,
    'filtro' => null,
    'href' => null,
    'hrefQuitar' => null,
    'activo' => false,
    'titulo' => null,
])

@php
    $acento = ['blue' => '', 'green' => 'is-green', 'amber' => 'is-amber', 'danger' => 'is-danger'][$color] ?? '';
    $ico = ['blue' => 'blue', 'green' => 'green', 'amber' => 'orange', 'danger' => 'red'][$color] ?? 'blue';
    $etiqueta = $href || $filtro ? ($href ? 'a' : 'button') : 'div';
    $clases = trim("card card--accent stat kpi {$acento}");

    $serie = array_values($serie ?? []);
    $n = count($serie);
    $max = $n ? max(1, max(array_column($serie, 'valor'))) : 1;
    $linea = '';
    if ($grafica === 'linea' && $n > 1) {
        $linea = collect($serie)->map(fn ($m, $i) => round($i * 120 / ($n - 1), 1).','.round(40 - ($m['valor'] / $max) * 34, 1))->implode(' ');
    }
    $fmt = fn ($v) => is_float($v) && floor($v) != $v ? number_format($v, 1) : number_format($v);
    $pct = max(0, min(100, (int) $pct));
@endphp

<{{ $etiqueta }}
    {{ $attributes->merge(['class' => $clases]) }}
    @if ($etiqueta === 'a') href="{{ $activo && $hrefQuitar ? $hrefQuitar : $href }}" aria-current="{{ $activo ? 'true' : 'false' }}" @endif
    @if ($etiqueta === 'button') type="button" data-kpi-filtro='@json($filtro)' aria-pressed="false" @endif
    @if ($titulo) title="{{ $titulo }}" @endif
>
    <span class="stat-ico {{ $ico }}">{{ $icon ?? '' }}</span>
    <span class="kpi-copy">
        <span class="stat-num">{{ $value }}</span>
        <span class="stat-lbl">{{ $label }}</span>
    </span>

    @if ($grafica === 'linea' && $n > 1)
        <span class="kpi-chart kpi-chart--linea" aria-hidden="true">
            <svg viewBox="0 0 120 44" preserveAspectRatio="none">
                <polygon points="0,44 {{ $linea }} 120,44" class="kpi-area"/>
                <polyline points="{{ $linea }}" class="kpi-line" vector-effect="non-scaling-stroke"/>
            </svg>
            <span class="kpi-eje"><span>{{ $serie[0]['mes'] }}</span><span>{{ $serie[$n - 1]['mes'] }}</span></span>
        </span>
    @elseif ($grafica === 'barras' && $n)
        <span class="kpi-chart kpi-chart--barras" aria-hidden="true">
            @foreach ($serie as $m)
                <span class="kpi-barra {{ $loop->last ? 'is-actual' : '' }}" title="{{ $m['mes'] }}: {{ $fmt($m['valor']) }}">
                    <i style="height:{{ $m['valor'] > 0 ? max(8, round($m['valor'] / $max * 100)) : 3 }}%"></i>
                    <small>{{ $m['mes'] }}</small>
                </span>
            @endforeach
        </span>
    @elseif ($grafica === 'dona')
        <span class="kpi-chart kpi-chart--dona" aria-hidden="true">
            <svg viewBox="0 0 36 36">
                <circle cx="18" cy="18" r="15.9155" class="kpi-dona-base"/>
                @if ($pct > 0)
                    <circle cx="18" cy="18" r="15.9155" class="kpi-dona-valor" stroke-dasharray="{{ $pct }} {{ 100 - $pct }}" stroke-dashoffset="25"/>
                @endif
                <text x="18" y="21" text-anchor="middle" class="kpi-dona-pct">{{ $pct }}%</text>
            </svg>
            @if ($leyendaNum !== null || $leyenda)
                <span class="kpi-dona-leyenda"><b>{{ $leyendaNum }}</b>{{ $leyenda }}</span>
            @endif
        </span>
    @endif
</{{ $etiqueta }}>
