@extends('layouts.dashboard')
@section('title', 'Mis órdenes')
@section('page-title', 'Mis órdenes')

@section('content')
    @include('structure.servicio_tecnico._estilos')

    <div class="st-acciones">
        @can('st.ver')
            <a href="{{ route('st.index') }}" class="btn btn--ghost">Todas las órdenes</a>
        @endcan
    </div>

    @foreach ($grupos as $titulo => $lista)
        @continue($lista->isEmpty() && in_array($titulo, ['Regresadas de validación', 'En validación', 'Otras abiertas'], true))
        <x-ui.card class="st-sec" style="padding:0; overflow-x:auto; {{ $loop->first ? '' : 'margin-top:18px;' }}">
            <div style="padding:16px 18px 6px; display:flex; align-items:center; gap:8px;">
                <x-ui.section-title style="margin:0;">{{ $titulo }}</x-ui.section-title>
                <span class="badge badge--plain">{{ $lista->count() }}</span>
            </div>
            @if ($lista->isEmpty())
                <div class="st-vacio">Nada aquí por ahora.</div>
            @else
                <table class="st-tabla st-tabla--tarjetas">
                    <thead><tr><th>Folio</th><th>Equipo</th><th>Cliente</th><th>Atendió</th><th>Estado</th><th>Falla reportada</th><th>Desde</th></tr></thead>
                    <tbody>
                        @foreach ($lista as $o)
                            <tr class="st-fila" data-href="{{ route('st.show', $o) }}">
                                <td><a class="st-folio" href="{{ route('st.show', $o) }}">{{ $o->folio }}</a></td>
                                <td class="st-c-ancho">{{ $o->equipo?->nombre() }}<span class="st-sub">{{ $o->equipo?->serie ? 'Serie '.$o->equipo->serie : 'Sin serie' }}</span></td>
                                <td class="st-c-ancho" data-k="Cliente">{{ $o->clienteTexto() }}</td>
                                <td data-k="Atendió"><x-ui.usuario :u="$o->receptor" vacio="—" /></td>
                                <td data-k="Estado"><span class="badge badge--{{ $o->estadoTono() }}">{{ $o->estadoLabel() }}</span></td>
                                <td class="st-c-ancho" data-k="Falla reportada" style="max-width:320px;">{{ \Illuminate\Support\Str::limit($o->falla_reportada, 90) }}</td>
                                <td data-k="Desde" style="white-space:nowrap;">{{ $o->updated_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>
    @endforeach

    @push('scripts')
    <script>
        document.querySelectorAll('.st-fila').forEach(function (tr) {
            tr.addEventListener('click', function (e) { if (!e.target.closest('a')) location.href = tr.dataset.href; });
        });
    </script>
    @endpush
@endsection
