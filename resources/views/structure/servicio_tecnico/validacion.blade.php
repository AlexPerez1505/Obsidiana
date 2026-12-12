@extends('layouts.dashboard')
@section('title', 'Validación técnica')
@section('page-title', 'Validación técnica')

@section('content')
    @include('structure.servicio_tecnico._estilos')

    <div class="st-acciones">
        <a href="{{ route('st.criterios.index') }}" class="btn btn--ghost">Criterios de aceptación</a>
        @can('st.ver')<a href="{{ route('st.index') }}" class="btn btn--ghost">Todas las órdenes</a>@endcan
    </div>

    <x-ui.card style="padding:0; overflow-x:auto;">
        <div style="padding:16px 18px 6px; display:flex; align-items:center; gap:8px;">
            <x-ui.section-title style="margin:0;">Esperando pruebas de salida</x-ui.section-title>
            <span class="badge badge--plain">{{ $ordenes->count() }}</span>
        </div>
        @if ($ordenes->isEmpty())
            <div class="st-vacio">No hay equipos esperando validación.</div>
        @else
            <table class="st-tabla">
                <thead><tr><th>Folio</th><th>Equipo</th><th>Cliente</th><th>Reparó</th><th>Esperando desde</th></tr></thead>
                <tbody>
                    @foreach ($ordenes as $o)
                        <tr class="st-fila" data-href="{{ route('st.show', $o) }}#validacion">
                            <td><a class="st-folio" href="{{ route('st.show', $o) }}#validacion">{{ $o->folio }}</a></td>
                            <td>{{ $o->equipo?->nombre() }}<span class="st-sub">{{ $o->equipo?->tipo }}{{ $o->equipo?->serie ? ' · Serie '.$o->equipo->serie : '' }}</span></td>
                            <td>{{ $o->clienteTexto() }}</td>
                            <td><x-ui.usuario :u="$o->ingeniero" vacio="—" />
                                @if ((int) $o->ingeniero_id === (int) auth()->id())<span class="st-sub">Tú la reparaste: la valida otra persona</span>@endif</td>
                            <td style="white-space:nowrap;">{{ $o->validacion_solicitada_en?->format('d/m/Y H:i') }}<span class="st-sub">{{ $o->validacion_solicitada_en?->diffForHumans() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>

    @push('scripts')
    <script>
        document.querySelectorAll('.st-fila').forEach(function (tr) {
            tr.addEventListener('click', function (e) { if (!e.target.closest('a')) location.href = tr.dataset.href; });
        });
    </script>
    @endpush
@endsection
