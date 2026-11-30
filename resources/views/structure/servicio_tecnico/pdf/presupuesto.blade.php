{{-- Presupuesto (o trabajo adicional) de servicio técnico. Nunca lleva costos internos. --}}
@extends('structure.garantias.pdf.layout')

@php
    $c = $o->customer;
    $e = $o->equipo;
    $money = fn ($n) => '$'.number_format((float) $n, 2);
    $dec = $p->decision;
@endphp

@section('tipo', ($p->esAmpliacion() ? 'Trabajo adicional ' : 'Presupuesto ').$p->folio)
@section('meta', ($p->enviado_en ? 'Emitido el '.$p->enviado_en->format('d/m/Y') : 'Borrador').($p->vigencia_hasta ? ' · Vigente hasta el '.$p->vigencia_hasta->format('d/m/Y') : ''))

@section('contenido')
    <h1 class="t">{{ $e?->nombre() }}</h1>
    <p class="sub">{{ $e?->tipo }}{{ $e?->serie ? ' · Serie '.$e->serie : '' }} · Orden {{ $o->folio }}</p>

    <table>
        <tr>
            <td style="width:50%; padding-right:20px; vertical-align:top;">
                <div class="rot" style="margin-top:0;">Cliente</div>
                <table class="par">
                    <tr><td class="k">Nombre</td><td class="v">{{ trim(($c->nombre ?? '').' '.($c->apellido ?? '')) }}</td></tr>
                    @if ($o->contacto)<tr><td class="k">Atención</td><td class="v">{{ $o->contacto->nombre }}</td></tr>@endif
                </table>
            </td>
            <td style="width:50%; vertical-align:top;">
                <div class="rot" style="margin-top:0;">Diagnóstico</div>
                <p style="margin:0; white-space:pre-line;">{{ $o->diagnostico_cliente }}</p>
            </td>
        </tr>
    </table>

    @if ($p->nota_cliente)
        <div class="rot">{{ $p->esAmpliacion() ? 'Qué encontramos al reparar' : 'Nota' }}</div>
        <p style="margin:0; white-space:pre-line;">{{ $p->nota_cliente }}</p>
    @endif

    <div class="rot">Conceptos</div>
    <table class="lista">
        <thead><tr><th>Concepto</th><th>Descripción</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Precio unit.</th><th style="text-align:right;">Importe</th></tr></thead>
        <tbody>
            @foreach ($p->conceptos as $x)
                <tr>
                    <td>{{ $x->categoriaLabel() }}</td>
                    <td><span class="nom">{{ $x->descripcion }}</span></td>
                    <td class="r">{{ rtrim(rtrim(number_format((float) $x->cantidad, 2), '0'), '.') }}</td>
                    <td class="r">{{ $money($x->precio_unitario) }}</td>
                    <td class="r">{{ $money($x->importe) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table style="margin-top:8px;">
        <tr><td style="width:70%;"></td><td style="text-align:right; color:#7a808a;">Subtotal</td><td style="text-align:right; width:90px;">{{ $money($p->subtotal) }}</td></tr>
        <tr><td></td><td style="text-align:right; color:#7a808a;">IVA</td><td style="text-align:right;">{{ $money($p->iva) }}</td></tr>
        <tr><td></td><td style="text-align:right; font-weight:bold; font-size:12px;">Total</td><td style="text-align:right; font-weight:bold; font-size:12px;">{{ $money($p->total) }}</td></tr>
    </table>

    @if ($p->plazo_dias)
        <div class="rot">Plazo estimado</div>
        <p style="margin:0;">{{ $p->plazo_dias }} días de trabajo a partir de la autorización{{ $p->esAmpliacion() ? ' del trabajo adicional' : '' }}.</p>
    @endif

    @if ($p->condiciones)
        <div class="rot">Condiciones</div>
        <p style="margin:0; white-space:pre-line;">{{ $p->condiciones }}</p>
    @endif

    <div class="rot">Respuesta</div>
    @if ($dec)
        <p style="margin:0;">{{ $dec->decision === 'aprobado' ? 'Aprobado' : 'Rechazado' }} por {{ $dec->nombre }} el {{ $dec->created_at?->format('d/m/Y H:i') }} ({{ $dec->canalLabel() }}).
            @if ($dec->motivo) Motivo: {{ $dec->motivo }} @endif</p>
    @else
        <p style="margin:0;">Apruébalo o recházalo desde tu liga de seguimiento:<br><span style="color:#007aff;">{{ $o->urlCliente() }}</span></p>
    @endif
@endsection
