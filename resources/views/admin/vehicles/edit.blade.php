@extends('layouts.dashboard')

@php
    $fotos = $vehicle->photos ?: [];
    $documentos = [
        'circulation_card_doc' => 'Tarjeta de circulación',
        'verification_doc' => 'Verificación vehicular',
        'tenancy_doc' => 'Pago de tenencia',
        'insurance_doc' => 'Póliza de seguro',
    ];
    $quitarFotos = (array) old('quitar_fotos', []);
    $quitarDocs = (array) old('quitar_docs', []);
@endphp

@section('title', 'Editar '.$vehicle->plate_number)
@section('page-title', 'Editar vehículo')
@section('page-sub', $vehicle->plate_number)

@section('content')
    <x-ui.page-header :title="'Editar '.$vehicle->plate_number" :back="route('admin.vehicles.show', $vehicle)" />

    <form method="POST" action="{{ route('admin.vehicles.update', $vehicle) }}" enctype="multipart/form-data" class="ve-form">
        @csrf
        @method('PUT')

        <div class="card">
            <x-ui.section-title style="margin:0 0 10px;">Datos del vehículo</x-ui.section-title>
            <div class="ve-grid">
                <x-ui.form-group label="Placa *" name="plate_number" :value="$vehicle->plate_number" required maxlength="20" />
                <x-ui.form-group label="Número de serie (VIN)" name="vin" :value="$vehicle->vin" maxlength="50" />
                <x-ui.form-group label="Marca" name="brand" :value="$vehicle->brand" maxlength="50" />
                <x-ui.form-group label="Modelo" name="model" :value="$vehicle->model" maxlength="50" />
                <x-ui.form-group label="Año" for="year">
                    <input type="number" id="year" name="year" value="{{ old('year', $vehicle->year) }}" min="1900" max="{{ date('Y') + 1 }}">
                </x-ui.form-group>
                <x-ui.form-group label="Color" name="color" :value="$vehicle->color" maxlength="50" />
                <x-ui.form-group label="Estado" for="status">
                    <select id="status" name="status" required>
                        @foreach ($estados as $valor => $texto)
                            <option value="{{ $valor }}" @selected(old('status', $vehicle->status) === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </x-ui.form-group>
                <x-ui.form-group label="Número de póliza" name="insurance_policy_number" :value="$vehicle->insurance_policy_number" maxlength="100" />
            </div>
            <p class="campo-nota" style="margin:4px 0 0;">«Inactivo» lo deja fuera de rutas y viáticos sin perder su historial.</p>
        </div>

        <div class="card">
            <x-ui.section-title style="margin:0 0 4px;">Fotos</x-ui.section-title>
            <p class="campo-nota" style="margin:0 0 10px;">Toca una foto para quitarla. Puedes sumar nuevas hasta tener 10; la primera queda como principal.</p>
            @if (count($fotos))
                <div class="ve-fotos">
                    @foreach ($fotos as $foto)
                        <label class="ve-foto">
                            <input type="checkbox" name="quitar_fotos[]" value="{{ $foto }}" @checked(in_array($foto, $quitarFotos, true))>
                            <img src="{{ asset('storage/'.$foto) }}" alt="Foto {{ $loop->iteration }}">
                            <span class="ve-quitar">Se quitará</span>
                        </label>
                    @endforeach
                </div>
            @endif
            <label class="vh-drop" for="veFotos">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span>Agregar fotos <small data-fotos-txt>frente, lateral, trasera, interior</small></span>
            </label>
            <input type="file" id="veFotos" name="photos[]" accept="image/*" multiple hidden>
            @error('photos')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="card">
            <x-ui.section-title style="margin:0 0 6px;">Documentos</x-ui.section-title>
            @foreach ($documentos as $campo => $nombre)
                <div class="vh-doc">
                    <div style="min-width:0; flex:1;">
                        <div class="t">{{ $nombre }}</div>
                        <div class="s" data-doc-estado>
                            @if ($vehicle->{$campo})
                                <a href="{{ asset('storage/'.$vehicle->{$campo}) }}" target="_blank" rel="noopener">Ver archivo actual</a>
                            @else
                                Sin archivo
                            @endif
                        </div>
                    </div>
                    @if ($vehicle->{$campo})
                        <label class="ve-check"><input type="checkbox" name="quitar_docs[]" value="{{ $campo }}" @checked(in_array($campo, $quitarDocs, true))> Quitar</label>
                    @endif
                    <input type="file" id="veDoc_{{ $campo }}" name="{{ $campo }}" accept=".jpg,.jpeg,.png,.pdf" hidden data-doc-input>
                    <label for="veDoc_{{ $campo }}" class="btn btn--ghost vh-doc-btn">{{ $vehicle->{$campo} ? 'Reemplazar' : 'Elegir' }}</label>
                </div>
                @error($campo)<p class="err">{{ $message }}</p>@enderror
            @endforeach
        </div>

        <div class="ve-pie">
            <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="btn btn--ghost">Cancelar</a>
            <button type="submit" class="btn">Guardar cambios</button>
        </div>
    </form>

    {{-- Eliminar: solo sin historial. Con historial se explica y se sugiere "Inactivo". --}}
    <div class="card ve-peligro">
        <div style="flex:1; min-width:0;">
            <b>Eliminar vehículo</b>
            <p class="campo-nota" style="margin:2px 0 0;">{{ $motivoNoEliminar ?? 'Se borra junto con sus fotos y documentos. No se puede deshacer.' }}</p>
        </div>
        @unless ($motivoNoEliminar)
            <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}"
                  data-confirm="¿Eliminar el vehículo {{ $vehicle->plate_number }} con sus fotos y documentos? No se puede deshacer.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn--danger">Eliminar</button>
            </form>
        @endunless
        @if ($motivoNoEliminar)
            <form method="POST" action="{{ route('admin.vehicles.destroyDefinitivo', $vehicle) }}"
                  data-confirm="Vas a eliminar definitivamente el vehículo {{ $vehicle->plate_number }} y toda su historia de prueba (combustible, mantenimientos, rutas, viáticos y viajes). Esta acción no se puede deshacer. ¿Continuar?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn--danger">Eliminar definitivamente</button>
            </form>
        @endif
    </div>

    <style>
        .ve-form { display:grid; gap:16px; max-width:820px; }
        .ve-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:0 16px; }
        .ve-grid select { width:100%; }
        .ve-fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px, 1fr)); gap:8px; margin-bottom:10px; }
        .ve-foto { position:relative; aspect-ratio:4/3; border-radius:8px; overflow:hidden; border:1px solid var(--border); cursor:pointer; margin:0; }
        .ve-foto input { position:absolute; opacity:0; pointer-events:none; }
        .ve-foto img { width:100%; height:100%; object-fit:cover; display:block; transition:opacity .15s ease; }
        .ve-quitar { position:absolute; inset:auto 6px 6px 6px; display:none; padding:3px 6px; border-radius:6px; text-align:center;
                     background:var(--danger); color:#fff; font-size:11px; font-weight:600; }
        .ve-foto:has(input:checked) { border-color:var(--danger); }
        .ve-foto:has(input:checked) img { opacity:.35; }
        .ve-foto:has(input:checked) .ve-quitar { display:block; }
        .ve-foto:has(input:focus-visible) { outline:2px solid var(--primary); outline-offset:2px; }
        .vh-drop { display:flex; align-items:center; gap:12px; margin:0; padding:14px 16px; cursor:pointer;
                   border:1px dashed var(--border); border-radius:10px; background:var(--surface-2); font-weight:600; }
        .vh-drop:hover { border-color:var(--primary); background:var(--primary-soft); }
        .vh-drop svg { width:22px; height:22px; color:var(--muted); flex:0 0 auto; }
        .vh-drop small { display:block; font-weight:400; color:var(--muted); font-size:12.5px; }
        .vh-doc { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); }
        .vh-doc:last-of-type { border-bottom:0; }
        .vh-doc .t { font-weight:600; font-size:14px; }
        .vh-doc .s { color:var(--muted); font-size:12.5px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .vh-doc .s.listo { color:var(--green); }
        .vh-doc-btn { margin:0; font-size:13px; cursor:pointer; flex:0 0 auto; }
        .ve-check { display:inline-flex; align-items:center; gap:5px; font-size:13px; color:var(--muted); cursor:pointer; }
        .ve-pie { display:flex; justify-content:flex-end; gap:10px; }
        .ve-peligro { display:flex; align-items:center; gap:16px; max-width:820px; margin-top:16px; border-color:color-mix(in srgb, var(--danger) 35%, var(--border)); }
        @media (max-width:640px) { .ve-pie { flex-direction:column-reverse; } .ve-pie .btn { width:100%; text-align:center; } .ve-peligro { flex-direction:column; align-items:stretch; } }
    </style>

    @push('scripts')
    <script>
    (function () {
        var fotos = document.getElementById('veFotos');
        fotos.addEventListener('change', function () {
            var n = fotos.files.length;
            document.querySelector('[data-fotos-txt]').textContent = n ? n + (n === 1 ? ' foto nueva lista' : ' fotos nuevas listas') : 'frente, lateral, trasera, interior';
        });
        document.querySelectorAll('[data-doc-input]').forEach(function (input) {
            input.addEventListener('change', function () {
                var estado = input.closest('.vh-doc').querySelector('[data-doc-estado]');
                if (input.files.length) { estado.textContent = 'Nuevo: ' + input.files[0].name; estado.classList.add('listo'); }
            });
        });
    })();
    </script>
    @endpush
@endsection
