@extends('layouts.dashboard')
@section('title', 'Importación de clientes')
@section('page-title', 'Importar clientes')

@section('content')
    @php
        $imp = $importacion;
        $revisada = $imp->revisada();
        $porCrear = $imp->porCrear();
        $problemas = $imp->problemas();
        $avisos = $imp->avisos();
        $ignoradas = $imp->detalle['ignoradas'] ?? [];
        $hayDescarga = $problemas || $avisos;
        $resultado = [
            'crear' => [$revisada ? 'Se crea' : 'Creado', 'badge--ok'],
            'duplicado' => ['Omitido por duplicado', 'badge--warn'],
            'error' => ['Error', 'badge--danger'],
        ];
    @endphp

    <x-ui.page-header :title="$revisada ? 'Vista previa de la importación' : 'Resumen de la importación'" :back="route('commercial.clientes.importar')" />

    <x-ui.card>
        <div class="imp-cab">
            <div style="min-width:0;">
                <div class="imp-archivo">{{ $imp->archivo_nombre }}</div>
                <div class="muted" style="font-size:12.5px;">
                    Subido por {{ $imp->usuario?->name ?? '—' }} el {{ $imp->created_at->format('d/m/Y H:i') }}
                    @if ($imp->importada_en) · importado el {{ $imp->importada_en->format('d/m/Y H:i') }} @endif
                </div>
            </div>
            <span class="badge {{ $imp->importada() ? 'badge--ok' : 'badge--plain' }}">{{ $imp->estadoLabel() }}</span>
        </div>

        <div class="imp-totales">
            <div class="imp-tot"><b>{{ number_format($imp->total_filas) }}</b><span>Filas leídas</span></div>
            <div class="imp-tot is-ok"><b>{{ number_format($porCrear) }}</b><span>{{ $revisada ? 'Se van a crear' : 'Clientes creados' }}</span></div>
            <div class="imp-tot is-warn"><b>{{ number_format($imp->duplicados) }}</b><span>Omitidos por duplicado</span></div>
            <div class="imp-tot is-danger"><b>{{ number_format($imp->errores) }}</b><span>Con error (no se importan)</span></div>
            <div class="imp-tot"><b>{{ number_format($imp->incompletos) }}</b><span>Sin estado o municipio</span></div>
        </div>

        @if ($ignoradas)
            <x-ui.alert style="margin:14px 0 0;">Estas columnas no se reconocieron y se ignoran: <b>{{ implode(', ', $ignoradas) }}</b>.</x-ui.alert>
        @endif

        @if ($revisada && $imp->error)
            <x-ui.alert type="danger" style="margin:14px 0 0;">El último intento no guardó nada y se deshizo todo. Puedes volver a confirmar.</x-ui.alert>
        @endif

        @if ($imp->importada())
            <x-ui.alert type="success" style="margin:14px 0 0;">
                Se crearon {{ number_format($imp->creados) }} clientes.
                @if ($imp->incompletos)
                    {{ $imp->incompletos === 1 ? '1 quedó' : number_format($imp->incompletos).' quedaron' }} con «Datos incompletos»: búscalos con ese filtro en la lista de clientes.
                @endif
            </x-ui.alert>
        @endif

        <div class="imp-acciones">
            @if ($hayDescarga)
                <a href="{{ route('commercial.clientes.importar.problemas', $imp) }}" class="btn btn--ghost">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Descargar Excel de errores y omitidos
                </a>
            @endif

            @if ($revisada)
                <form method="POST" action="{{ route('commercial.clientes.importar.destroy', $imp) }}"
                      data-confirm="Se descarta esta vista previa y no se guarda ningún cliente." data-confirm-title="Descartar importación" data-confirm-ok="Descartar" data-confirm-danger>
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn--ghost">Descartar</button>
                </form>
                <form method="POST" action="{{ route('commercial.clientes.importar.confirmar', $imp) }}" id="impConfirmar"
                      data-confirm="Se van a crear {{ number_format($porCrear) }} clientes. Los duplicados y las filas con error no se guardan. Si algo falla, no se guarda ninguno."
                      data-confirm-title="Confirmar importación" data-confirm-ok="Importar {{ number_format($porCrear) }}">
                    @csrf
                    <button type="submit" class="btn" @disabled($porCrear === 0)>Confirmar importación</button>
                </form>
            @else
                <a href="{{ route('commercial.clientes.index') }}" class="btn">Ir a clientes</a>
            @endif
        </div>
        @if ($revisada && $porCrear === 0)
            <p class="muted" style="margin:8px 0 0; font-size:12.5px; text-align:right;">No hay ningún cliente nuevo que importar en este archivo.</p>
        @endif
    </x-ui.card>

    <x-ui.card style="margin-top:18px; padding:0; overflow-x:auto;">
        <div style="padding:16px 18px 6px;">
            <x-ui.section-title style="margin:0;">Primeras {{ count($imp->muestra()) }} filas</x-ui.section-title>
        </div>
        <table class="imp-tabla">
            <thead>
                <tr><th class="n">Fila</th><th>Resultado</th><th>Nombre</th><th>Teléfono</th><th>Tipo</th><th>Estado / municipio</th><th>Asesor</th><th>Detalle</th></tr>
            </thead>
            <tbody>
                @foreach ($imp->muestra() as $f)
                    <tr>
                        <td class="n muted">{{ $f['fila'] }}</td>
                        <td><span class="badge {{ $resultado[$f['resultado']][1] }}">{{ $resultado[$f['resultado']][0] }}</span></td>
                        <td>{{ $f['nombre'] }}</td>
                        <td>{{ $f['telefono'] ?: '—' }}</td>
                        <td>{{ $f['etapa'] === 'prospecto' ? 'Prospecto' : ($f['etapa'] ? 'Cliente' : '—') }}</td>
                        <td>
                            @if ($f['estado'])
                                {{ $f['estado'] }}{{ $f['municipio'] ? ' · '.$f['municipio'] : '' }}
                            @else
                                <span class="muted">—</span>
                            @endif
                            @if ($f['resultado'] === 'crear' && $f['incompleto'])
                                <span class="badge badge--plain" style="margin-left:4px;">Datos incompletos</span>
                            @endif
                        </td>
                        <td>{{ $f['asesor'] ?? 'Sin asesor' }}</td>
                        <td class="imp-det">
                            @if ($f['motivo']) <span class="imp-mal">{{ $f['motivo'] }}</span> @endif
                            @foreach ($f['avisos'] as $a) <span class="imp-aviso">{{ $a }}</span> @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    @if ($problemas)
        <x-ui.card style="margin-top:18px; padding:0; overflow-x:auto;">
            <div style="padding:16px 18px 6px;">
                <x-ui.section-title style="margin:0;">Filas que no se importan ({{ number_format(count($problemas)) }})</x-ui.section-title>
                @if (count($problemas) > 200)
                    <p class="muted" style="margin:4px 0 0; font-size:12.5px;">Se muestran las primeras 200; el Excel de descarga las trae todas.</p>
                @endif
            </div>
            <table class="imp-tabla">
                <thead><tr><th class="n">Fila</th><th>ID origen</th><th>Nombre</th><th>Teléfono</th><th>Resultado</th><th>Motivo</th></tr></thead>
                <tbody>
                    @foreach (array_slice($problemas, 0, 200) as $p)
                        <tr>
                            <td class="n muted">{{ $p['fila'] }}</td>
                            <td>{{ $p['id_origen'] ?: '—' }}</td>
                            <td>{{ $p['nombre'] }}</td>
                            <td>{{ $p['telefono'] ?: '—' }}</td>
                            <td><span class="badge {{ $resultado[$p['resultado']][1] }}">{{ $resultado[$p['resultado']][0] }}</span></td>
                            <td class="imp-det"><span class="{{ $p['resultado'] === 'error' ? 'imp-mal' : 'imp-aviso' }}">{{ $p['motivo'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    @endif

    <style>
        .imp-cab { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
        .imp-archivo { font-weight:600; font-size:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .imp-totales { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-top:16px; }
        .imp-tot { border:1px solid var(--border); border-radius:10px; padding:12px 14px; display:flex; flex-direction:column; gap:2px; }
        .imp-tot b { font-size:22px; font-weight:700; line-height:1.1; }
        .imp-tot span { font-size:12px; color:var(--muted); }
        .imp-tot.is-ok b { color:var(--green); }
        .imp-tot.is-warn b { color:var(--accent); }
        .imp-tot.is-danger b { color:var(--danger); }
        .imp-acciones { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:8px; margin-top:16px; }
        .imp-acciones form { margin:0; }
        .imp-tabla { width:100%; border-collapse:collapse; font-size:13px; }
        .imp-tabla th { text-align:left; font-weight:600; color:var(--muted); font-size:12px; padding:9px 12px; border-bottom:1px solid var(--border); white-space:nowrap; }
        .imp-tabla td { padding:9px 12px; border-bottom:1px solid var(--border); vertical-align:top; }
        .imp-tabla tr:last-child td { border-bottom:0; }
        .imp-tabla .n { text-align:right; }
        .imp-det { min-width:240px; font-size:12.5px; }
        .imp-det span { display:block; }
        .imp-mal { color:var(--danger); }
        .imp-aviso { color:var(--muted); }
        @media (max-width: 900px) { .imp-totales { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    </style>

    @push('scripts')
    <script>
    // Tras aceptar el modal: el botón avisa que está trabajando y no se puede dar dos veces.
    document.getElementById('impConfirmar')?.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var b = this.querySelector('button'); b.disabled = true; b.textContent = 'Importando…';
    });
    </script>
    @endpush
@endsection
