{{-- Reporte de servicio: diagnóstico, trabajo realizado, refacciones, pruebas de salida y garantía. --}}
@extends('structure.garantias.pdf.layout')

@php
    $c = $o->customer;
    $e = $o->equipo;
    $trabajos = $o->trabajos->where('tipo', 'trabajo');
    $refacciones = $o->trabajos->where('tipo', 'refaccion');
    $vence = $o->validada_en && $o->garantia_servicio_dias ? $o->validada_en->copy()->addDays($o->garantia_servicio_dias) : null;
    $resultados = \App\Models\OrdenServicioPrueba::RESULTADOS;
@endphp

@section('tipo', 'Reporte de servicio '.$o->folio)
@section('meta', 'Validado el '.$o->validada_en?->format('d/m/Y'))

@section('contenido')
    <h1 class="t">{{ $e?->nombre() }}</h1>
    <p class="sub">{{ $e?->tipo }}{{ $e?->serie ? ' · Serie '.$e->serie : '' }}{{ $e?->inventario_cliente ? ' · Inventario '.$e->inventario_cliente : '' }}</p>

    <table>
        <tr>
            <td style="width:50%; padding-right:20px; vertical-align:top;">
                <div class="rot" style="margin-top:0;">Cliente</div>
                <table class="par">
                    <tr><td class="k">Nombre</td><td class="v">{{ trim(($c->nombre ?? '').' '.($c->apellido ?? '')) }}</td></tr>
                    @if ($o->contacto)<tr><td class="k">Contacto</td><td class="v">{{ $o->contacto->nombre }}</td></tr>@endif
                    <tr><td class="k">Recibido</td><td class="v">{{ $o->recibida_en?->format('d/m/Y') }}</td></tr>
                </table>
            </td>
            <td style="width:50%; vertical-align:top;">
                <div class="rot" style="margin-top:0;">Servicio</div>
                <table class="par">
                    <tr><td class="k">Ingeniero</td><td class="v">{{ $o->ingeniero?->name ?? '—' }}</td></tr>
                    <tr><td class="k">Validó</td><td class="v">{{ $o->validador?->name ?? '—' }}</td></tr>
                    <tr><td class="k">Garantía</td><td class="v">{{ $o->garantia_servicio_dias ? $o->garantia_servicio_dias.' días'.($vence ? ' (hasta '.$vence->format('d/m/Y').')' : '') : 'Sin garantía' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rot">Falla reportada</div>
    <p style="margin:0; white-space:pre-line;">{{ $o->falla_reportada }}</p>

    <div class="rot">Diagnóstico</div>
    <p style="margin:0; white-space:pre-line;">{{ $o->diagnostico_cliente }}</p>

    <div class="rot">Trabajo realizado</div>
    @forelse ($trabajos as $t)
        <p style="margin:0 0 3px;">· {{ $t->descripcion }}</p>
    @empty
        <p style="margin:0;">{{ $o->trabajo_sugerido }}</p>
    @endforelse

    @if ($refacciones->isNotEmpty())
        <div class="rot">Refacciones instaladas</div>
        <table class="lista">
            <thead><tr><th>Refacción</th><th style="text-align:right;">Cantidad</th></tr></thead>
            <tbody>
                @foreach ($refacciones as $r)
                    <tr><td><span class="nom">{{ $r->descripcion }}</span></td><td class="r">{{ rtrim(rtrim(number_format((float) $r->cantidad, 2), '0'), '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($validacion)
        <div class="rot">Pruebas de salida</div>
        <table class="lista">
            <thead><tr><th>Prueba</th><th>Resultado</th><th>Observación</th></tr></thead>
            <tbody>
                @foreach ($validacion->pruebas as $pr)
                    <tr><td><span class="nom">{{ $pr->prueba }}</span></td><td>{{ $resultados[$pr->resultado] ?? $pr->resultado }}</td><td>{{ $pr->observacion ?: '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @if ($validacion->observaciones)<p style="margin:6px 0 0; white-space:pre-line;">{{ $validacion->observaciones }}</p>@endif
    @endif

    <p style="color:#a8aeb8; font-size:8.5px; margin:12px 0 0;">
        La garantía cubre el trabajo realizado y las refacciones instaladas en este servicio. No cubre daños por golpes, líquidos, mal uso ni fallas de componentes distintos a los reparados.
    </p>

    <table style="margin-top:28px;">
        <tr>
            <td style="width:45%; text-align:center; vertical-align:bottom;">
                @if ($firma)<img src="{{ $firma }}" alt="" style="max-height:60px;"><br>@endif
                <div style="border-top:1px solid #c8ccd2; padding-top:4px; font-size:9px;">Validación técnica · {{ $o->validador?->name }}</div>
            </td>
            <td style="width:10%;"></td>
            <td style="width:45%; text-align:center; vertical-align:bottom;">
                <div style="border-top:1px solid #c8ccd2; padding-top:4px; font-size:9px;">Recibe de conformidad (cliente)</div>
            </td>
        </tr>
    </table>
@endsection
