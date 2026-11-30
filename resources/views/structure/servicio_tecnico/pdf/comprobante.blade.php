{{--
    Comprobante de recepción de un equipo para servicio técnico: qué se
    recibió, con qué accesorios, en qué condición y el folio para darle
    seguimiento (con el QR a la liga del cliente). Usa el mismo formato que
    la póliza de garantía.
--}}
@extends('structure.garantias.pdf.layout')

@php
    $c = $o->customer;
    $e = $o->equipo;
@endphp

@section('tipo', 'Comprobante de recepción '.$o->folio)
@section('meta', 'Recibido el '.$o->recibida_en?->format('d/m/Y H:i'))

@section('contenido')
    <table>
        <tr>
            <td style="width:72%; vertical-align:top;">
                <h1 class="t">{{ $e?->nombre() }}</h1>
                <p class="sub">{{ $e?->tipo }}{{ $e?->serie ? ' · Serie '.$e->serie : ' · Sin serie visible' }}{{ $e?->inventario_cliente ? ' · Inventario '.$e->inventario_cliente : '' }}</p>
            </td>
            <td style="width:28%; text-align:right; vertical-align:top;">
                <img src="{{ $qr }}" alt="" style="width:92px; height:92px;"><br>
                <span style="font-size:8px; color:#7a808a;">Escanea para ver el avance</span>
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td style="width:50%; padding-right:20px; vertical-align:top;">
                <div class="rot" style="margin-top:6px;">Cliente</div>
                <table class="par">
                    <tr><td class="k">Nombre</td><td class="v">{{ trim(($c->nombre ?? '').' '.($c->apellido ?? '')) }}</td></tr>
                    @if ($o->contacto)<tr><td class="k">Contacto</td><td class="v">{{ $o->contacto->nombre }}{{ $o->contacto->telefono ? ' · '.$o->contacto->telefono : '' }}</td></tr>@endif
                    @if ($c?->telefono)<tr><td class="k">Teléfono</td><td class="v">{{ $c->telefono }}</td></tr>@endif
                </table>
            </td>
            <td style="width:50%; vertical-align:top;">
                <div class="rot" style="margin-top:6px;">Recepción</div>
                <table class="par">
                    <tr><td class="k">Folio</td><td class="v">{{ $o->folio }}</td></tr>
                    <tr><td class="k">Llegó</td><td class="v">{{ $o->llegada === 'paqueteria' ? 'Por paquetería'.($o->paqueteria_entrada ? ' ('.$o->paqueteria_entrada.')' : '') : 'En persona' }}</td></tr>
                    @if ($o->guia_entrada)<tr><td class="k">Guía</td><td class="v">{{ $o->guia_entrada }}</td></tr>@endif
                    <tr><td class="k">Recibió</td><td class="v">{{ $o->receptor?->name ?? '—' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rot">Falla que reporta el cliente</div>
    <p style="margin:0; white-space:pre-line;">{{ $o->falla_reportada }}</p>

    <div class="rot">Condición física al recibirlo</div>
    <p style="margin:0; white-space:pre-line;">{{ $o->condicion_fisica ?: 'Sin observaciones.' }}</p>

    <div class="rot">Accesorios recibidos</div>
    <p style="margin:0;">{{ implode(', ', $o->accesoriosTexto()) ?: 'Ninguno: solo el equipo.' }}</p>

    @if ($o->acepta_cargo_diagnostico)
        <div class="rot">Cargo de diagnóstico acordado</div>
        <p style="margin:0;">${{ number_format((float) $o->cargo_diagnostico, 2) }} (IVA incluido), solo si no se aprueba la reparación.</p>
    @endif

    @if ($fotos->isNotEmpty())
        <div class="rot">Fotos al recibirlo</div>
        <table>
            <tr>
                @foreach ($fotos as $f)
                    <td style="width:25%; padding:0 4px 0 0;"><img src="{{ $f }}" alt="" style="width:100%; max-height:120px;"></td>
                @endforeach
                @for ($i = $fotos->count(); $i < 4; $i++)<td style="width:25%;"></td>@endfor
            </tr>
        </table>
    @endif

    <div class="rot">Seguimiento</div>
    <p style="margin:0;">Consulta el avance de tu equipo en cualquier momento con el código QR o en:<br>
        <span style="color:#007aff;">{{ $o->urlCliente() }}</span></p>
    <p style="color:#a8aeb8; font-size:8.5px; margin:10px 0 0;">
        Este comprobante ampara la recepción del equipo descrito para su revisión. El presupuesto de reparación se envía por separado y no se realiza ningún trabajo con costo sin la autorización del cliente.
    </p>

    <table style="margin-top:34px;">
        <tr>
            <td style="width:45%; border-top:1px solid #c8ccd2; padding-top:4px; text-align:center; font-size:9px;">Entrega (cliente o paquetería)</td>
            <td style="width:10%;"></td>
            <td style="width:45%; border-top:1px solid #c8ccd2; padding-top:4px; text-align:center; font-size:9px;">Recibe · {{ $o->receptor?->name }}</td>
        </tr>
    </table>
@endsection
