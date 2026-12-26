@extends('layouts.dashboard')
@section('title', 'Servicio técnico')
@section('page-title', 'Servicio técnico')

@section('content')
    @include('structure.servicio_tecnico._estilos')
    @php
        use App\Models\OrdenServicio as OS;
        $n = fn (array $estados) => (int) collect($estados)->sum(fn ($e) => (int) ($conteos[$e] ?? 0));
        $grupos = [
            ['Por asignar', [OS::RECIBIDA], 'amber', 'Equipos recibidos sin ingeniero'],
            ['En diagnóstico', [OS::ASIGNADA, OS::EN_DIAGNOSTICO], 'blue', 'Asignadas o en revisión'],
            ['Esperando al cliente', [OS::DIAGNOSTICO_PUBLICADO, OS::ESPERANDO_DECISION, OS::AMPLIACION_PENDIENTE], 'amber', 'Presupuesto por enviar o por decidir'],
            ['En reparación', [OS::APROBADA, OS::EN_REPARACION, OS::ESPERA_REFACCION], 'blue', 'Aprobadas, en reparación o esperando refacción'],
            ['En validación', [OS::EN_VALIDACION], 'blue', 'Pruebas de salida pendientes'],
            ['Listas para devolución', [OS::LISTA_DEVOLUCION], 'green', 'Reparadas o por devolver sin reparar'],
            ['Entregadas', [OS::ENTREGADA], 'green', 'Ya regresaron al cliente'],
        ];
        $abiertas = $n(array_merge(...array_column(array_slice($grupos, 0, 6), 1)));
        $pct = fn ($x) => $abiertas ? (int) round($x * 100 / $abiertas) : 0;
        $estado = request('estado');
        $hayFiltros = request()->hasAny(['q', 'estado', 'ingeniero', 'desde', 'hasta', 'saldo']);
    @endphp

    <div class="st-acciones">
        @can('st.diagnosticar')
            <a href="{{ route('st.mis') }}" class="btn btn--ghost">Mis órdenes</a>
        @endcan
        @can('st.recibir')
            <a href="{{ route('st.create') }}" class="btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Recibir equipo
            </a>
        @endcan
    </div>

    <div class="kpi-row">
        @foreach ($grupos as [$titulo, $estados, $color, $ayuda])
            @php $clave = implode(',', $estados); $valor = $n($estados); @endphp
            <x-ui.kpi :value="$valor" :label="$titulo" :color="$color" grafica="dona" :pct="$pct($valor)" :leyenda-num="$abiertas" leyenda="abiertas"
                      :href="route('st.index', ['estado' => $clave])" :href-quitar="route('st.index')" :activo="$estado === $clave" :titulo="$ayuda">
                <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg></x-slot:icon>
            </x-ui.kpi>
        @endforeach
    </div>

    <form method="GET" class="st-filtros" id="stFiltros">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Folio, cliente, modelo, serie o guía" autocomplete="off">
        <select name="estado" aria-label="Estado">
            <option value="">Todos los estados</option>
            <option value="sin_reparar" @selected($estado === 'sin_reparar')>Canceladas o no aprobadas</option>
            @foreach (\Illuminate\Support\Arr::except(OS::ESTADOS, [OS::RECHAZADA, OS::CANCELADA]) as $clave => $e)
                <option value="{{ $clave }}" @selected($estado === $clave)>{{ $e[0] }}</option>
            @endforeach
        </select>
        <select name="ingeniero" aria-label="Ingeniero" @disabled($ingenieros->isEmpty())>
            <option value="">Todos los ingenieros</option>
            <option value="sin" @selected(request('ingeniero') === 'sin')>Sin asignar</option>
            @foreach ($ingenieros as $i)
                <option value="{{ $i->id }}" @selected((string) request('ingeniero') === (string) $i->id)>{{ $i->name }}</option>
            @endforeach
        </select>
        <select name="saldo" aria-label="Cobranza">
            <option value="">Cobranza: todas</option>
            <option value="con" @selected(request('saldo') === 'con')>Con saldo pendiente</option>
            <option value="sin_venta" @selected(request('saldo') === 'sin_venta')>Listas sin venta</option>
        </select>
        <input type="date" name="desde" value="{{ request('desde') }}" aria-label="Recibida desde" title="Recibida desde">
        <input type="date" name="hasta" value="{{ request('hasta') }}" aria-label="Recibida hasta" title="Recibida hasta">
        <div style="display:flex; gap:6px;">
            <button class="btn" type="submit">Buscar</button>
            @if ($hayFiltros)
                <a href="{{ route('st.index') }}" class="btn btn--ghost">Limpiar</a>
            @endif
        </div>
    </form>

    <x-ui.card style="padding:0; overflow-x:auto;">
        @if ($ordenes->isEmpty())
            <div class="st-vacio">{{ $hayFiltros ? 'No hay órdenes con esos filtros.' : 'Todavía no hay órdenes de servicio técnico.' }}</div>
        @else
            <table class="st-tabla st-tabla--tarjetas">
                <thead><tr><th>Folio</th><th>Equipo</th><th>Cliente</th><th>Atendió</th><th>Ingeniero</th><th>Estado</th><th>Cobro</th><th>Recibida</th></tr></thead>
                <tbody>
                    @foreach ($ordenes as $o)
                        <tr class="st-fila" data-href="{{ route('st.show', $o) }}">
                            <td><a class="st-folio" href="{{ route('st.show', $o) }}">{{ $o->folio }}</a>
                                @if ($o->guia_entrada)<span class="st-sub">Guía {{ $o->guia_entrada }}</span>@endif</td>
                            <td class="st-c-ancho">{{ $o->equipo?->nombre() }}<span class="st-sub">{{ $o->equipo?->serie ? 'Serie '.$o->equipo->serie : 'Sin serie' }}</span></td>
                            <td class="st-c-ancho" data-k="Cliente">{{ $o->clienteTexto() }}</td>
                            <td data-k="Atendió"><x-ui.usuario :u="$o->receptor" vacio="—" /></td>
                            <td data-k="Ingeniero"><x-ui.usuario :u="$o->ingeniero" vacio="—" /></td>
                            <td data-k="Estado"><span class="badge badge--{{ $o->estadoTono() }}">{{ $o->estadoLabel() }}</span>
                                @if ($o->estado_entrega === 'enviado')<span class="st-sub">Enviado</span>@endif</td>
                            @php [$ct, $cto] = $o->estadoCobro(); @endphp
                            <td data-k="Cobro">@if (in_array($o->estado, ['lista_devolucion', 'entregada'], true) || $o->venta)<span class="badge badge--{{ $cto }}">{{ $ct }}</span>
                                @if ($o->saldo() > 0)<span class="st-sub">${{ number_format($o->saldo(), 2) }}</span>@endif @else<span class="st-sub">—</span>@endif</td>
                            <td data-k="Recibida" style="white-space:nowrap;">{{ $o->recibida_en?->format('d/m/Y') }}<span class="st-sub">{{ $o->recibida_en?->diffForHumans() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>
    <div style="margin-top:12px;">{{ $ordenes->links() }}</div>

    @push('scripts')
    <script>
        document.querySelectorAll('.st-fila').forEach(function (tr) {
            tr.addEventListener('click', function (e) { if (!e.target.closest('a')) location.href = tr.dataset.href; });
        });
        document.querySelectorAll('#stFiltros select, #stFiltros input[type=date]').forEach(function (el) {
            el.addEventListener('change', function () { el.form.submit(); });
        });
    </script>
    @endpush
@endsection
