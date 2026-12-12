{{-- Lista de archivos y enlaces. $lista = [['tipo'=>'archivo','ruta','nombre','mime'] | ['tipo'=>'enlace','url','nombre']] --}}
@if (! empty($lista))
<div class="es-adj">
    @foreach ($lista as $i => $a)
        @php
            $esArchivo = ($a['tipo'] ?? 'archivo') === 'archivo';
            $href = $esArchivo ? \Illuminate\Support\Facades\Storage::disk('public')->url($a['ruta']) : $a['url'];
            $ext = $esArchivo ? pathinfo($a['nombre'] ?? $a['ruta'], PATHINFO_EXTENSION) : 'web';
            $img = $esArchivo && str_starts_with($a['mime'] ?? '', 'image/');
        @endphp
        <span style="display:inline-flex; align-items:center; gap:4px;">
            <a href="{{ $href }}" target="_blank" rel="noopener" @if ($esArchivo) download="{{ $a['nombre'] ?? '' }}" @endif>
                @if ($img)<img src="{{ $href }}" alt="" loading="lazy">@else<span class="es-adj-ext">{{ \Illuminate\Support\Str::limit($ext, 4, '') }}</span>@endif
                <span><b>{{ $a['nombre'] ?? $href }}</b><small>{{ $esArchivo ? (isset($a['peso']) ? number_format($a['peso'] / 1048576, 1).' MB' : 'Archivo') : 'Enlace' }}</small></span>
            </a>
            @isset($quitar)
                <form method="POST" action="{{ $quitar($i) }}" data-confirm="¿Quitar «{{ $a['nombre'] ?? 'este archivo' }}» de tu trabajo?" style="margin:0">@csrf @method('DELETE')
                    <button type="submit" class="es-icon-btn" title="Quitar" aria-label="Quitar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                </form>
            @endisset
        </span>
    @endforeach
</div>
@endif
