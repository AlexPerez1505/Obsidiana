@extends('layouts.dashboard')
@section('title', 'Trabajo de '.$persona->name)
@section('page-title', 'Espacios de trabajo')

{{-- «Tu trabajo» en un espacio (como «Ver tu trabajo» del aula): cada tarea con su estado y calificación. --}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $soyYo = $persona->id === auth()->id();
        $calif = $tareas->filter(fn ($t) => $t->calificacion !== null && $t->publicacion?->puntos);
        $prom = $calif->isNotEmpty() ? round($calif->avg(fn ($t) => $t->calificacion / $t->publicacion->puntos * 100)) : null;
        $resumen = [
            'Asignadas' => $tareas->count(),
            'Entregadas' => $tareas->filter(fn ($t) => in_array($t->estadoEntrega(), ['entregada', 'aprobada', 'respondida'], true))->count(),
            'Atrasadas' => $tareas->filter(fn ($t) => $t->atrasada())->count(),
            'Promedio' => $prom !== null ? $prom.'%' : '—',
        ];
        $filtros = ['todo' => 'Todo', 'asignado' => 'Asignado', 'entregado' => 'Entregado', 'devuelto' => 'Devuelto', 'calificado' => 'Calificado', 'atrasado' => 'Atrasado'];
        $aqui = fn ($f) => $soyYo ? route('marketing.espacios.mitrabajo', [$espacio, 'f' => $f]) : route('marketing.espacios.trabajo', [$espacio, $persona, 'f' => $f]);
    @endphp

    <x-ui.page-header :title="$espacio->nombre" :back="route('marketing.espacios.show', [$espacio, 'tab' => $gestiona && ! $soyYo ? 'entregas' : 'trabajo'])" />

    <div style="max-width:900px; margin:0 auto">
        <div style="display:flex; align-items:center; gap:16px; padding:6px 0 18px; border-bottom:1px solid var(--border); flex-wrap:wrap">
            @include('structure.gestion_marketing.espacios._avatar', ['u' => $persona, 'clase' => 'es-av--lg'])
            <h2 style="margin:0; font-size:26px; font-weight:500; flex:1">{{ $persona->name }}</h2>
            @if ($gestiona && $gente->count() > 1)
                <form method="GET" data-live="off" style="margin:0" onsubmit="return false">
                    <select aria-label="Ver el trabajo de" onchange="location.href=this.value">
                        @foreach ($gente as $g)<option value="{{ route('marketing.espacios.trabajo', [$espacio, $g]) }}" @selected($g->id === $persona->id)>{{ $g->name }}</option>@endforeach
                    </select>
                </form>
            @endif
        </div>

        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin:16px 0">
            @foreach ($resumen as $k => $v)
                <div class="es-box" style="margin:0; text-align:center"><b style="font-size:22px; {{ $k === 'Atrasadas' && $v ? 'color:#b91c1c' : '' }}">{{ $v }}</b><div class="es-muted">{{ $k }}</div></div>
            @endforeach
        </div>

        <div class="es-sub">
            <div class="es-seg">
                @foreach ($filtros as $k => $txt)<a class="{{ $filtro === $k ? 'is-on' : '' }}" href="{{ $aqui($k) }}">{{ $txt }}</a>@endforeach
            </div>
        </div>

        <div class="es-box" style="padding:4px 12px">
            @forelse ($lista as $t)
                @php $p = $t->publicacion; $nArch = count($t->entrega_archivos ?? []) + ($t->delivery_link ? 1 : 0); @endphp
                <a class="es-item" style="border-bottom:1px solid var(--border); border-radius:0" href="{{ route('marketing.espacios.publicacion', array_filter([$espacio, $p, 'entrega' => $gestiona && ! $soyYo ? $t->id : null])) }}">
                    <span class="es-item-t"><b>{{ $t->title }} @if ($nArch)<span class="es-muted" style="font-weight:500; font-size:12px">· {{ $nArch }} {{ $nArch === 1 ? "adjunto" : "adjuntos" }}</span>@endif</b>
                        <small>{{ $p?->vence_en ? 'Fecha de entrega: '.$p->vence_en->translatedFormat('j M Y, H:i') : 'Sin fecha de entrega' }}@if ($p?->esPregunta()) · Pregunta @endif</small></span>
                    <span class="es-item-r">
                        @if ($nota = $t->calificacionTexto())
                            <span class="es-nota" style="font-size:16px">{{ $nota }}</span>
                            @if ($t->entregadaTarde())<br><span class="es-tarde">Entregado con retraso</span>@endif
                        @else
                            @include('structure.gestion_marketing.espacios._chip', ['t' => $t])
                            @if ($p?->puntos)<br><span>— / {{ $p->puntos }}</span>@endif
                        @endif
                    </span>
                </a>
            @empty
                <div class="es-grupo-v" style="padding:20px 4px; text-align:center">No hay trabajo con este filtro.</div>
            @endforelse
        </div>
    </div>
@endsection
