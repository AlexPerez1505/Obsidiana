@extends('layouts.dashboard')
@section('title', 'Reutilizar publicación')
@section('page-title', 'Espacios de trabajo')

{{-- Elegir una tarea, pregunta o material de cualquier espacio que gestiono para copiarla aquí. --}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $icono = [
            'tarea' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'pregunta' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
            'material' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        ];
    @endphp

    <x-ui.page-header :title="'Reutilizar publicación · '.$espacio->nombre" :back="route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo'])" />

    <form method="GET" class="es-sub" data-live="off">
        <select name="de" onchange="this.form.submit()" aria-label="Espacio de origen">
            <option value="">Todos mis espacios</option>
            @foreach ($origenes as $o)<option value="{{ $o->id }}" @selected((string) request('de') === (string) $o->id)>{{ $o->nombre }}</option>@endforeach
        </select>
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por título…" style="min-width:240px">
        <button class="btn btn--ghost">Buscar</button>
        <span class="es-muted" style="margin-left:auto">Se copia como nueva: título, instrucciones, puntos y archivos. La fecha y a quién se asigna los eliges tú.</span>
    </form>

    <div class="es-box" style="padding:4px 12px">
        @forelse ($pubs as $p)
            <div class="es-item" style="border-bottom:1px solid var(--border); border-radius:0">
                <span class="es-ico" style="background: {{ $p->tipo === 'material' ? '#64748b' : $p->espacio->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono[$p->tipo] !!}</svg></span>
                <span class="es-item-t"><b>{{ $p->titulo }}</b>
                    <small>{{ \App\Models\MkPublicacion::TIPOS[$p->tipo] }} · {{ $p->espacio->nombre }} · {{ $p->created_at->translatedFormat('j M Y') }}@if ($p->adjuntos) · {{ count($p->adjuntos) }} {{ count($p->adjuntos) === 1 ? 'archivo' : 'archivos' }}@endif</small></span>
                <a class="btn btn--ghost" href="{{ route('marketing.espacios.nueva', [$espacio, 'desde' => $p->id]) }}">Reutilizar</a>
            </div>
        @empty
            <div class="es-grupo-v" style="padding:20px 4px; text-align:center">No encontramos publicaciones para reutilizar.</div>
        @endforelse
    </div>
@endsection
