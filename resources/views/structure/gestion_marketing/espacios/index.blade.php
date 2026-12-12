@extends('layouts.dashboard')
@section('title', 'Espacios de trabajo')
@section('page-title', 'Espacios de trabajo')
@section('page-sub', 'Asigna trabajo por equipo o campaña, recibe las entregas y apruébalas o devuélvelas con correcciones.')

{{--
    Portada de los espacios de Marketing (al estilo de un aula): las
    tarjetas de cada espacio, lo que tengo pendiente, lo que me toca
    revisar y el calendario de entregas.
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $hoy = now();
        $atrasadas = $pendientes->filter(fn ($t) => $t->atrasada());
        $porEntregar = $pendientes->filter(fn ($t) => in_array($t->estadoEntrega(), ['asignada', 'en_curso', 'devuelta'], true) && ! $t->atrasada());
        $tabs = [
            'espacios' => ['Espacios', null],
            'pendientes' => ['Mis pendientes', $atrasadas->count() + $porEntregar->count()],
            'revisar' => ['Por revisar', $porRevisar->count()],
            'calendario' => ['Calendario', null],
            'archivados' => ['Archivados', null],
        ];
    @endphp

    <x-ui.page-header title="Espacios de trabajo">
        @if ($puedeCrear)
            <button type="button" class="btn" onclick="document.getElementById('esNuevo').showModal()">+ Crear espacio</button>
        @endif
    </x-ui.page-header>

    <nav class="es-tabs" aria-label="Vistas">
        @foreach ($tabs as $clave => [$txt, $n])
            <a class="es-tab {{ $vista === $clave ? 'is-on' : '' }}" href="{{ route('marketing.espacios.index', $clave === 'espacios' ? [] : ['vista' => $clave]) }}">
                {{ $txt }} @if ($n)<b class="{{ $clave === 'pendientes' && $atrasadas->isNotEmpty() ? 'is-alerta' : '' }}">{{ $n }}</b>@endif
            </a>
        @endforeach
    </nav>

    {{-- ===================== Tarjetas de espacios ===================== --}}
    @if (in_array($vista, ['espacios', 'archivados'], true))
        @if ($espacios->isEmpty())
            <div class="es-vacio-g">
                <b>{{ $vista === 'archivados' ? 'No hay espacios archivados' : 'Todavía no estás en ningún espacio' }}</b>
                @if ($vista === 'espacios')
                    {{ $puedeCrear ? 'Crea uno por equipo (Redes, Diseño, Video) o por campaña o congreso.' : 'Cuando te agreguen a uno, aparecerá aquí.' }}
                @endif
            </div>
        @else
            <div class="es-grid">
                @foreach ($espacios as $e)
                    <a class="es-card" href="{{ route('marketing.espacios.show', $e) }}">
                        <div class="es-card-top" style="background: {{ $e->color }}">
                            <h3>{{ $e->nombre }}</h3>
                            <p>{{ $e->responsables->pluck('name')->take(2)->implode(', ') ?: 'Sin responsable' }}</p>
                            @if ($r = $e->responsables->first())
                                <span class="es-card-av">@include('structure.gestion_marketing.espacios._avatar', ['u' => $r, 'clase' => 'es-av--lg'])</span>
                            @endif
                        </div>
                        <div class="es-card-body">
                            @forelse ($e->publicaciones->take(3) as $p)
                                <div class="es-prox"><span>{{ $p->titulo }}</span><span>{{ $p->vence_en->translatedFormat('D j M') }}</span></div>
                            @empty
                                <span class="es-vacio">{{ $e->descripcion ?: 'Sin entregas próximas.' }}</span>
                            @endforelse
                        </div>
                        <div class="es-card-foot">
                            <span>{{ $e->personas_count }} {{ $e->personas_count === 1 ? 'persona' : 'personas' }}</span>
                            @php $mias = $pendientes->where('espacio_id', $e->id)->filter(fn ($t) => in_array($t->estadoEntrega(), ['asignada', 'en_curso', 'devuelta'], true))->count(); @endphp
                            @if ($mias)<span style="color:var(--primary); font-weight:600">{{ $mias }} por entregar</span>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    @endif

    {{-- ===================== Mis pendientes ===================== --}}
    @if ($vista === 'pendientes')
        @php
            $grupos = [
                'Atrasadas' => $atrasadas,
                'Esta semana' => $porEntregar->filter(fn ($t) => $t->due_date && $t->due_date->lte($hoy->copy()->endOfWeek())),
                'Más adelante' => $porEntregar->filter(fn ($t) => $t->due_date && $t->due_date->gt($hoy->copy()->endOfWeek())),
                'Sin fecha' => $porEntregar->filter(fn ($t) => ! $t->due_date),
                'Entregadas, en revisión' => $pendientes->filter(fn ($t) => $t->estadoEntrega() === 'entregada'),
                'Aprobadas recientemente' => $pendientes->filter(fn ($t) => $t->estadoEntrega() === 'aprobada')->sortByDesc('updated_at')->take(10),
            ];
        @endphp
        @if ($pendientes->isEmpty())
            <div class="es-vacio-g"><b>No tienes tareas asignadas</b>Cuando te asignen una en algún espacio, aparecerá aquí.</div>
        @endif
        @foreach ($grupos as $titulo => $lista)
            @continue($lista->isEmpty())
            <div class="es-mod">
                <div class="es-mod-cab"><h3 style="font-size:16px">{{ $titulo }} <span class="es-muted">· {{ $lista->count() }}</span></h3></div>
                @foreach ($lista as $t)
                    <a class="es-item" href="{{ route('marketing.espacios.publicacion', [$t->espacio_id, $t->publicacion_id]) }}">
                        <span class="es-ico" style="background: {{ $t->espacio?->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
                        <span class="es-item-t"><b>{{ $t->title }}</b><small>{{ $t->espacio?->nombre }}</small></span>
                        <span class="es-item-r">
                            @include('structure.gestion_marketing.espacios._chip', ['t' => $t])<br>
                            {{ $t->publicacion?->vence_en ? 'Entrega '.$t->publicacion->vence_en->translatedFormat('D j M, H:i') : 'Sin fecha' }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endforeach
    @endif

    {{-- ===================== Por revisar ===================== --}}
    @if ($vista === 'revisar')
        @if ($porRevisar->isEmpty())
            <div class="es-vacio-g"><b>Nada por revisar</b>Las entregas de tus espacios aparecerán aquí en cuanto alguien entregue.</div>
        @else
            @foreach ($porRevisar as $t)
                <a class="es-item" href="{{ route('marketing.espacios.publicacion', [$t->espacio_id, $t->publicacion_id, 'entrega' => $t->id]) }}">
                    @include('structure.gestion_marketing.espacios._avatar', ['u' => $t->user])
                    <span class="es-item-t"><b>{{ $t->user?->name }} · {{ $t->title }}</b><small>{{ $t->espacio?->nombre }}</small></span>
                    <span class="es-item-r">Entregó {{ $t->entregado_at?->diffForHumans() }}
                        @if ($t->publicacion?->vence_en && $t->entregado_at?->gt($t->publicacion->vence_en))<br><span class="es-chip es-chip--tarde">Tarde</span>@endif
                    </span>
                </a>
            @endforeach
        @endif
    @endif

    {{-- ===================== Calendario ===================== --}}
    @if ($vista === 'calendario')
        @php
            $ini = $mes->copy()->startOfMonth()->startOfWeek();
            $fin = $mes->copy()->endOfMonth()->endOfWeek();
            $esp = request('espacio');
        @endphp
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
            <a class="es-icon-btn" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'mes' => $mes->copy()->subMonth()->format('Y-m'), 'espacio' => $esp]) }}" aria-label="Mes anterior"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
            <a class="es-icon-btn" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'mes' => $mes->copy()->addMonth()->format('Y-m'), 'espacio' => $esp]) }}" aria-label="Mes siguiente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg></a>
            <h3 style="margin:0 8px; font-size:18px; text-transform:capitalize">{{ $mes->translatedFormat('F Y') }}</h3>
            <a class="btn btn--ghost" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'espacio' => $esp]) }}">Hoy</a>
            <form method="GET" style="margin-left:auto" data-live="off">
                <input type="hidden" name="vista" value="calendario"><input type="hidden" name="mes" value="{{ $mes->format('Y-m') }}">
                <select name="espacio" onchange="this.form.submit()">
                    <option value="">Todos los espacios</option>
                    @foreach ($todosLosEspacios as $e)<option value="{{ $e->id }}" @selected((string) $esp === (string) $e->id)>{{ $e->nombre }}</option>@endforeach
                </select>
            </form>
        </div>
        <div class="es-cal">
            @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)<div class="es-cal-h">{{ $d }}</div>@endforeach
            @for ($d = $ini->copy(); $d->lte($fin); $d->addDay())
                <div class="es-cal-d {{ $d->month !== $mes->month ? 'is-fuera' : '' }} {{ $d->isToday() ? 'is-hoy' : '' }}">
                    <span class="es-cal-n">{{ $d->day }}</span>
                    @foreach ($delMes->get($d->toDateString(), []) as $p)
                        <a class="es-cal-ev" style="background: {{ $p->espacio->color }}" href="{{ route('marketing.espacios.publicacion', [$p->espacio_id, $p]) }}" title="{{ $p->espacio->nombre }} · {{ $p->titulo }} · {{ $p->vence_en->format('H:i') }}">{{ $p->vence_en->format('H:i') }} {{ $p->titulo }}</a>
                    @endforeach
                </div>
            @endfor
        </div>
    @endif

    {{-- ===================== Crear espacio ===================== --}}
    @if ($puedeCrear)
        <dialog class="es-dlg" id="esNuevo">
            <form method="POST" action="{{ route('marketing.espacios.store') }}" data-live="off">
                @csrf
                <h3>Crear espacio</h3>
                @include('structure.gestion_marketing.espacios._form_espacio', ['e' => null])
                <div class="es-acciones" style="margin-top:16px">
                    <button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button>
                    <button type="submit" class="btn">Crear</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
