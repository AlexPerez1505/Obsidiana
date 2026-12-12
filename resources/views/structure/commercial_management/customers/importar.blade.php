@extends('layouts.dashboard')
@section('title', 'Importar clientes')
@section('page-title', 'Importar clientes')

@section('content')
    <x-ui.page-header title="Importar clientes desde Excel" :back="route('commercial.clientes.index')" />

    <div class="rgrid-sidebar">
        <div>
            <x-ui.card>
                <x-ui.section-title style="margin:0 0 6px;">1. Sube el archivo</x-ui.section-title>
                <p class="muted" style="margin:0 0 14px; font-size:13.5px;">
                    Se lee solo la hoja <b>«Para importar»</b>; las demás hojas se ignoran. Primero verás una vista previa
                    con lo que se va a crear: <b>nada se guarda hasta que confirmes</b>.
                </p>

                <form method="POST" action="{{ route('commercial.clientes.importar.store') }}" enctype="multipart/form-data" id="impForm">
                    @csrf
                    <label class="imp-drop" id="impDrop">
                        <input type="file" name="archivo" id="impArchivo" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="28" height="28"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13l3 4M11 13l-3 4M14 13h3M14 17h3"/></svg>
                        <span class="imp-drop-t" id="impNombre">Elige o arrastra aquí el Excel (.xlsx)</span>
                        <span class="imp-drop-s">Hasta {{ number_format($maxFilas) }} clientes · 10 MB</span>
                    </label>
                    @error('archivo')
                        <x-ui.alert type="danger" style="margin:12px 0 0;">{{ $message }}</x-ui.alert>
                    @enderror
                    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                        <button type="submit" class="btn" id="impEnviar">Revisar archivo</button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card style="margin-top:18px; padding:0; overflow-x:auto;">
                <div style="padding:16px 18px 6px;"><x-ui.section-title style="margin:0;">Importaciones anteriores</x-ui.section-title></div>
                @if ($historial->isEmpty())
                    <p class="muted" style="padding:6px 18px 18px; margin:0; font-size:13.5px;">Todavía no se ha importado ningún archivo.</p>
                @else
                    <table class="imp-tabla">
                        <thead>
                            <tr><th>Fecha</th><th>Archivo</th><th>Quién</th><th>Estado</th><th class="n">Creados</th><th class="n">Duplicados</th><th class="n">Errores</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($historial as $imp)
                                <tr>
                                    <td>{{ ($imp->importada_en ?? $imp->created_at)->format('d/m/Y H:i') }}</td>
                                    <td style="max-width:220px; overflow:hidden; text-overflow:ellipsis;">{{ $imp->archivo_nombre }}</td>
                                    <td><x-ui.usuario :u="$imp->usuario" vacio="—" /></td>
                                    <td><span class="badge {{ $imp->importada() ? 'badge--ok' : 'badge--plain' }}">{{ $imp->estadoLabel() }}</span></td>
                                    <td class="n">{{ $imp->importada() ? number_format($imp->creados) : '—' }}</td>
                                    <td class="n">{{ number_format($imp->duplicados) }}</td>
                                    <td class="n">{{ number_format($imp->errores) }}</td>
                                    <td><a href="{{ route('commercial.clientes.importar.show', $imp) }}" class="btn btn--ghost" style="padding:5px 10px; font-size:12.5px;">Ver</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-ui.card>
        </div>

        <div>
            <x-ui.card>
                <x-ui.section-title style="margin:0 0 10px;">Cómo debe venir el archivo</x-ui.section-title>
                <p class="muted" style="margin:0 0 10px; font-size:13px;">Hoja <b>«Para importar»</b>, con estos encabezados en la primera fila:</p>
                <p class="imp-cols">ID origen · Tipo · Nombre · Apellido · Teléfono · RFC · Correo · Asesor de ventas (original) · Tipo de equipo · Congreso · Recibe promoción · Estado (sugerido por lada) · Municipio · Colonia · Código postal · Calle y número · Comentarios · Nombre original</p>
                <a href="{{ route('commercial.clientes.importar.plantilla') }}" class="btn btn--ghost" style="margin-top:4px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Descargar plantilla
                </a>

                <ul class="imp-reglas">
                    <li><b>Obligatorios:</b> nombre y teléfono a 10 dígitos (se acepta con lada 52 delante).</li>
                    <li><b>Tipo:</b> Cliente o Prospecto. Vacío = Cliente.</li>
                    <li><b>Apellido:</b> puede ir vacío o con «-».</li>
                    <li><b>Duplicados:</b> si el teléfono, el ID origen o el RFC ya existen, la fila se omite.</li>
                    <li><b>Asesor, tipo de equipo y congreso:</b> se buscan por nombre (sin importar acentos ni mayúsculas). Si no existen, el cliente queda sin ese dato.</li>
                    <li><b>Estado y municipio:</b> pueden faltar; el cliente queda marcado como <b>«Datos incompletos»</b>.</li>
                    <li>No se crean seguimientos ni se mandan avisos. Los importados no cuentan en «Nuevos este mes».</li>
                </ul>
            </x-ui.card>
        </div>
    </div>

    <style>
        .imp-drop { display:flex; flex-direction:column; align-items:center; gap:6px; padding:28px 16px; border:1.5px dashed var(--border); border-radius:12px; background:var(--surface); color:var(--muted); cursor:pointer; text-align:center; transition:border-color .15s, background .15s; }
        .imp-drop:hover, .imp-drop.is-over { border-color:var(--primary); background:var(--primary-soft); color:var(--primary); }
        .imp-drop.is-listo { border-style:solid; border-color:var(--primary); color:var(--text, inherit); }
        .imp-drop input { position:absolute; width:1px; height:1px; opacity:0; pointer-events:none; }
        .imp-drop-t { font-weight:600; font-size:14px; }
        .imp-drop-s { font-size:12.5px; color:var(--muted); }
        .imp-cols { font-size:12.5px; line-height:1.55; margin:0 0 10px; padding:10px 12px; border:1px solid var(--border); border-radius:10px; }
        .imp-reglas { margin:14px 0 0; padding-left:18px; font-size:13px; line-height:1.5; display:grid; gap:6px; }
        .imp-tabla { width:100%; border-collapse:collapse; font-size:13px; }
        .imp-tabla th { text-align:left; font-weight:600; color:var(--muted); font-size:12px; padding:9px 12px; border-bottom:1px solid var(--border); white-space:nowrap; }
        .imp-tabla td { padding:9px 12px; border-bottom:1px solid var(--border); white-space:nowrap; }
        .imp-tabla tr:last-child td { border-bottom:0; }
        .imp-tabla .n { text-align:right; }
    </style>

    @push('scripts')
    <script>
    (function () {
        var drop = document.getElementById('impDrop'), input = document.getElementById('impArchivo'),
            nombre = document.getElementById('impNombre'), form = document.getElementById('impForm'), enviar = document.getElementById('impEnviar');
        function pintar() {
            var f = input.files && input.files[0];
            nombre.textContent = f ? f.name : 'Elige o arrastra aquí el Excel (.xlsx)';
            drop.classList.toggle('is-listo', !!f);
        }
        input.addEventListener('change', pintar);
        ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
        drop.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; pintar(); } });
        form.addEventListener('submit', function (e) {
            var f = input.files && input.files[0];
            if (!f) { e.preventDefault(); showToast('Elige el archivo de Excel.', 'error'); return; }
            if (!/\.xlsx$/i.test(f.name)) { e.preventDefault(); showToast('El archivo debe ser de Excel (.xlsx).', 'error'); return; }
            enviar.disabled = true; enviar.textContent = 'Revisando… puede tardar unos segundos';
        });
    })();
    </script>
    @endpush
@endsection
