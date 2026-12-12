@extends('layouts.dashboard')
@section('title', 'Espacios de trabajo')
@section('page-title', 'Espacios de trabajo')
@section('page-sub', 'Asigna trabajo por equipo o campaña, recibe las entregas y apruébalas o devuélvelas con correcciones.')

{{--
    Portada de los espacios de Marketing (al estilo de un aula): tarjetas
    de cada espacio, mis pendientes (Asignado / Sin entregar / Hecho), lo
    que me toca revisar, el calendario por semana o mes y mis ajustes.
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $yo = auth()->user();
        $hoy = now();
        $abiertos = fn ($t) => in_array($t->estadoEntrega(), ['asignada', 'en_curso', 'devuelta'], true);
        $atrasadas = $pendientes->filter(fn ($t) => $t->atrasada());
        $porEntregar = $pendientes->filter(fn ($t) => $abiertos($t) && ! $t->atrasada());
        $gestionaAlguno = $puedeCrear || $porRevisar->isNotEmpty() || $espacios->contains(fn ($e) => $e->gestiona($yo));
        $tabs = ['espacios' => ['Espacios', null], 'pendientes' => ['Mis pendientes', $atrasadas->count() + $porEntregar->count()]]
            + ($gestionaAlguno ? ['revisar' => ['Para revisar', $porRevisar->count()]] : [])
            + ['calendario' => ['Calendario', null], 'archivados' => ['Archivados', null], 'ajustes' => ['Ajustes', null]];
        $iconos = [
            'tarea' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'pregunta' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
        ];
        $proximas = $porEntregar->filter(fn ($t) => $t->publicacion?->vence_en)->sortBy(fn ($t) => $t->publicacion->vence_en)->take(3);
    @endphp

    <x-ui.page-header title="Espacios de trabajo">
        <button type="button" class="btn btn--ghost" onclick="document.getElementById('esUnirse').showModal()">Unirse con código</button>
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
        @if ($vista === 'espacios' && ($proximas->isNotEmpty() || $atrasadas->isNotEmpty()))
            <div class="es-proxima">
                <b>Fecha de entrega próxima</b>
                <div class="es-proxima-l">
                    @if ($atrasadas->isNotEmpty())
                        <a href="{{ route('marketing.espacios.index', ['vista' => 'pendientes', 'pt' => 'sin_entregar']) }}" style="background:#fee2e2; color:#b91c1c"><i style="background:#dc2626"></i>{{ $atrasadas->count() }} {{ $atrasadas->count() === 1 ? 'atrasada' : 'atrasadas' }}</a>
                    @endif
                    @foreach ($proximas as $t)
                        <a href="{{ route('marketing.espacios.publicacion', [$t->espacio_id, $t->publicacion_id]) }}"><i style="background: {{ $t->espacio?->color }}"></i>{{ \Illuminate\Support\Str::limit($t->title, 40) }} · {{ $t->publicacion->vence_en->translatedFormat('D j M') }}</a>
                    @endforeach
                </div>
                <a href="{{ route('marketing.espacios.index', ['vista' => 'pendientes']) }}" style="font-size:13px; font-weight:600">Ver pendientes</a>
            </div>
        @endif

        @if ($espacios->isEmpty())
            <div class="es-vacio-g">
                <b>{{ $vista === 'archivados' ? 'No hay espacios archivados' : 'Todavía no estás en ningún espacio' }}</b>
                @if ($vista === 'espacios')
                    {{ $puedeCrear ? 'Crea uno por equipo (Redes, Diseño, Video) o por campaña o congreso.' : 'Cuando te agreguen a uno, aparecerá aquí. También puedes unirte con el código que te den.' }}
                @endif
            </div>
        @else
            <div class="es-grid">
                @foreach ($espacios as $e)
                    @php
                        $gestionaE = $e->gestiona($yo);
                        $mias = $pendientes->where('espacio_id', $e->id)->filter($abiertos);
                        // Para esta semana: lo mío; quien gestiona ve todo lo del espacio.
                        $semanaE = $gestionaE ? $e->publicaciones : $e->publicaciones->filter(fn ($p) => $mias->contains('publicacion_id', $p->id));
                        $foto = $e->portadaUrl();
                    @endphp
                    <div class="es-card">
                        <a class="es-card-top {{ $foto ? 'has-foto' : '' }}" href="{{ route('marketing.espacios.show', $e) }}"
                           style="background-color: {{ $e->color }}; @if ($foto) background-image:url('{{ $foto }}'); @endif">
                            @unless ($foto)@include('structure.gestion_marketing.espacios._ilustracion', ['tema' => $e->tema])@endunless
                            <h3>{{ $e->nombre }}</h3>
                            <p>{{ $e->responsables->pluck('name')->take(2)->implode(', ') ?: 'Sin responsable' }}</p>
                        </a>
                        @if ($r = $e->responsables->first())
                            <span class="es-card-av" style="top:70px; bottom:auto">@include('structure.gestion_marketing.espacios._avatar', ['u' => $r, 'clase' => 'es-av--lg'])</span>
                        @endif
                        <div class="es-card-body">
                            @if ($semanaE->isNotEmpty())
                                <h5>Para esta semana</h5>
                                @foreach ($semanaE->take(3) as $p)
                                    <a class="es-prox" href="{{ route('marketing.espacios.publicacion', [$e, $p]) }}"><span>{{ $p->titulo }}</span><span>{{ $p->vence_en->translatedFormat('D j') }}</span></a>
                                @endforeach
                            @else
                                <span class="es-vacio">{{ $e->descripcion ?: 'No hay entregas para esta semana.' }}</span>
                            @endif
                        </div>
                        <div class="es-card-foot">
                            <span>{{ $e->personas_count }} {{ $e->personas_count === 1 ? 'persona' : 'personas' }}</span>
                            @if ($mias->count())<span style="color:var(--primary); font-weight:600">· {{ $mias->count() }} por entregar</span>@endif
                            <span class="es-card-ic">
                                @if ($e->rolDe($yo))
                                    <a href="{{ route('marketing.espacios.mitrabajo', $e) }}" title="Tu trabajo en «{{ $e->nombre }}»" aria-label="Tu trabajo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M7 18c1-2.5 3-3.5 5-3.5s4 1 5 3.5"/></svg></a>
                                @endif
                                <a href="{{ route('marketing.espacios.show', [$e, 'tab' => 'archivos']) }}" title="Archivos de «{{ $e->nombre }}»" aria-label="Archivos"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></a>
                                <a href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'modo' => 'semana', 'espacio' => $e->id]) }}" title="Calendario de «{{ $e->nombre }}»" aria-label="Calendario"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></a>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- ===================== Mis pendientes ===================== --}}
    @if ($vista === 'pendientes')
        @php
            $pt = in_array(request('pt'), ['sin_entregar', 'hecho'], true) ? request('pt') : 'asignado';
            $esp = request('espacio');
            $mios = $pendientes->when($esp, fn ($c) => $c->where('espacio_id', (int) $esp));
            $vence = fn ($t) => $t->publicacion?->vence_en;
            $finSem = $hoy->copy()->endOfWeek();
            $finProx = $hoy->copy()->addWeek()->endOfWeek();
            $iniSem = $hoy->copy()->startOfWeek();
            $iniPasada = $hoy->copy()->subWeek()->startOfWeek();
            if ($pt === 'asignado') {
                $base = $mios->filter(fn ($t) => $abiertos($t) && ! $t->atrasada());
                $grupos = [
                    'Sin fecha de entrega' => $base->filter(fn ($t) => ! $vence($t)),
                    'Esta semana' => $base->filter(fn ($t) => $vence($t) && $vence($t)->lte($finSem)),
                    'Próxima semana' => $base->filter(fn ($t) => $vence($t) && $vence($t)->gt($finSem) && $vence($t)->lte($finProx)),
                    'Más tarde' => $base->filter(fn ($t) => $vence($t) && $vence($t)->gt($finProx)),
                ];
            } elseif ($pt === 'sin_entregar') {
                $base = $mios->filter(fn ($t) => $t->atrasada());
                $grupos = [
                    'Esta semana' => $base->filter(fn ($t) => $vence($t)->gte($iniSem)),
                    'Semana pasada' => $base->filter(fn ($t) => $vence($t)->lt($iniSem) && $vence($t)->gte($iniPasada)),
                    'Anteriores' => $base->filter(fn ($t) => $vence($t)->lt($iniPasada)),
                ];
            } else {
                $base = $mios->filter(fn ($t) => in_array($t->estadoEntrega(), ['entregada', 'aprobada', 'respondida'], true));
                $cuando = fn ($t) => $t->entregado_at ?? $t->updated_at;
                $grupos = [
                    'Esta semana' => $base->filter(fn ($t) => $cuando($t)->gte($iniSem)),
                    'Semana pasada' => $base->filter(fn ($t) => $cuando($t)->lt($iniSem) && $cuando($t)->gte($iniPasada)),
                    'Anteriores' => $base->filter(fn ($t) => $cuando($t)->lt($iniPasada)),
                ];
            }
            $url = fn ($extra) => route('marketing.espacios.index', array_merge(['vista' => 'pendientes', 'pt' => $pt, 'espacio' => $esp], $extra));
        @endphp
        <div class="es-sub">
            <div class="es-seg">
                <a class="{{ $pt === 'asignado' ? 'is-on' : '' }}" href="{{ $url(['pt' => 'asignado']) }}">Asignado</a>
                <a class="{{ $pt === 'sin_entregar' ? 'is-on' : '' }}" href="{{ $url(['pt' => 'sin_entregar']) }}">Sin entregar @if ($atrasadas->count())({{ $atrasadas->count() }})@endif</a>
                <a class="{{ $pt === 'hecho' ? 'is-on' : '' }}" href="{{ $url(['pt' => 'hecho']) }}">Hecho</a>
            </div>
            <form method="GET" data-live="off" style="margin-left:auto">
                <input type="hidden" name="vista" value="pendientes"><input type="hidden" name="pt" value="{{ $pt }}">
                <select name="espacio" onchange="this.form.submit()" aria-label="Espacio">
                    <option value="">Todos los espacios</option>
                    @foreach ($todosLosEspacios as $e)<option value="{{ $e->id }}" @selected((string) $esp === (string) $e->id)>{{ $e->nombre }}</option>@endforeach
                </select>
            </form>
        </div>

        <div class="es-box" style="padding:4px 18px">
            @foreach ($grupos as $titulo => $lista)
                <details class="es-grupo" @if ($lista->isNotEmpty()) open @endif>
                    <summary>{{ $titulo }} <span class="es-n">{{ $lista->count() }}</span></summary>
                    @forelse ($lista->sortBy(fn ($t) => $vence($t) ?? $t->created_at) as $t)
                        <a class="es-item" href="{{ route('marketing.espacios.publicacion', [$t->espacio_id, $t->publicacion_id]) }}">
                            <span class="es-ico" style="background: {{ $t->espacio?->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $iconos[$t->publicacion?->tipo] ?? $iconos['tarea'] !!}</svg></span>
                            <span class="es-item-t"><b>{{ $t->title }}</b>
                                <small>{{ $t->espacio?->nombre }} · {{ $pt === 'hecho' ? 'Entregado '.($t->entregado_at ?? $t->updated_at)->translatedFormat('D j M') : ($vence($t) ? 'Entrega '.$vence($t)->translatedFormat('l j M, H:i') : 'Publicado '.$t->created_at->translatedFormat('D j M')) }}</small></span>
                            <span class="es-item-r">
                                @if ($nota = $t->calificacionTexto())<span class="es-nota">{{ $nota }}</span><br>@endif
                                @include('structure.gestion_marketing.espacios._chip', ['t' => $t])
                            </span>
                        </a>
                    @empty
                        <div class="es-grupo-v">{{ $pt === 'sin_entregar' ? 'Nada atrasado aquí.' : 'No hay nada aquí.' }}</div>
                    @endforelse
                </details>
            @endforeach
        </div>
    @endif

    {{-- ===================== Para revisar ===================== --}}
    @if ($vista === 'revisar')
        <div class="es-sub">
            <span class="es-muted">Cada tarea con cuántas personas entregaron. Abre una para aprobar, devolver o calificar.</span>
            <form method="GET" data-live="off" style="margin-left:auto">
                <input type="hidden" name="vista" value="revisar">
                <select name="espacio" onchange="this.form.submit()" aria-label="Espacio">
                    <option value="">Todos los espacios</option>
                    @foreach ($todosLosEspacios as $e)<option value="{{ $e->id }}" @selected((string) request('espacio') === (string) $e->id)>{{ $e->nombre }}</option>@endforeach
                </select>
            </form>
        </div>
        @if ($paraRevisar->isEmpty())
            <div class="es-vacio-g"><b>Nada por revisar</b>Aquí aparecen las tareas de tus espacios con sus entregas.</div>
        @else
            <div class="es-box" style="padding:6px 10px">
                @foreach ($paraRevisar as $p)
                    @php $primera = $p->por_revisar_count ? \App\Models\Task::where('publicacion_id', $p->id)->where('status', 'revision')->orderBy('entregado_at')->value('id') : null; @endphp
                    <a class="es-item" href="{{ route('marketing.espacios.publicacion', array_filter([$p->espacio_id, $p, 'entrega' => $primera])) }}">
                        <span class="es-ico" style="background: {{ $p->espacio->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $iconos[$p->tipo] ?? $iconos['tarea'] !!}</svg></span>
                        <span class="es-item-t"><b>{{ $p->titulo }}</b><small>{{ $p->espacio->nombre }} · {{ $p->vence_en ? 'Entrega '.$p->vence_en->translatedFormat('D j M, H:i') : 'Sin fecha de entrega' }}</small></span>
                        <span style="display:flex; gap:18px; text-align:center; font-size:12px; color:var(--muted)">
                            @if ($p->tipo === 'tarea')<span><b style="display:block; font-size:20px; color: {{ $p->por_revisar_count ? 'var(--primary)' : 'var(--text)' }}">{{ $p->por_revisar_count }}</b>Por revisar</span>@endif
                            <span><b style="display:block; font-size:20px; color:var(--text)">{{ $p->tipo === 'pregunta' ? $p->hechas_count : $p->por_revisar_count + $p->hechas_count }}</b>{{ $p->tipo === 'pregunta' ? 'Respondidas' : 'Entregadas' }}</span>
                            <span><b style="display:block; font-size:20px; color:var(--text)">{{ $p->entregas_count }}</b>Asignadas</span>
                            @if ($p->puntos)<span><b style="display:block; font-size:20px; color:var(--text)">{{ $p->calificadas_count }}</b>Calificadas</span>@endif
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    @endif

    {{-- ===================== Calendario ===================== --}}
    @if ($vista === 'calendario')
        @php
            $esp = request('espacio');
            $nav = $modo === 'semana'
                ? ['ant' => ['semana' => $semana->copy()->subWeek()->toDateString()], 'sig' => ['semana' => $semana->copy()->addWeek()->toDateString()],
                   'titulo' => $semana->translatedFormat('j M').' – '.$semana->copy()->endOfWeek()->translatedFormat('j M Y')]
                : ['ant' => ['mes' => $mes->copy()->subMonth()->format('Y-m')], 'sig' => ['mes' => $mes->copy()->addMonth()->format('Y-m')],
                   'titulo' => $mes->translatedFormat('F Y')];
            $cal = fn ($extra = []) => route('marketing.espacios.index', array_merge(['vista' => 'calendario', 'modo' => $modo, 'espacio' => $esp], $extra));
        @endphp
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
            <a class="es-icon-btn" href="{{ $cal($nav['ant']) }}" aria-label="Anterior"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
            <a class="es-icon-btn" href="{{ $cal($nav['sig']) }}" aria-label="Siguiente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg></a>
            <h3 style="margin:0 8px; font-size:18px; text-transform:capitalize">{{ $nav['titulo'] }}</h3>
            <a class="btn btn--ghost" href="{{ $cal() }}">Hoy</a>
            <div class="es-seg">
                <a class="{{ $modo === 'semana' ? 'is-on' : '' }}" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'modo' => 'semana', 'espacio' => $esp]) }}">Semana</a>
                <a class="{{ $modo === 'mes' ? 'is-on' : '' }}" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'modo' => 'mes', 'espacio' => $esp]) }}">Mes</a>
            </div>
            <form method="GET" style="margin-left:auto" data-live="off">
                <input type="hidden" name="vista" value="calendario"><input type="hidden" name="modo" value="{{ $modo }}">
                @if ($modo === 'semana')<input type="hidden" name="semana" value="{{ $semana->toDateString() }}">@else<input type="hidden" name="mes" value="{{ $mes->format('Y-m') }}">@endif
                <select name="espacio" onchange="this.form.submit()" aria-label="Espacio">
                    <option value="">Todos los espacios</option>
                    @foreach ($todosLosEspacios as $e)<option value="{{ $e->id }}" @selected((string) $esp === (string) $e->id)>{{ $e->nombre }}</option>@endforeach
                </select>
            </form>
        </div>

        @if ($modo === 'semana')
            <div class="es-sem">
                @for ($d = $semana->copy(); $d->lte($semana->copy()->endOfWeek()); $d->addDay())
                    <div class="es-sem-d {{ $d->isToday() ? 'is-hoy' : '' }}">
                        <div class="es-sem-h"><small>{{ $d->translatedFormat('D') }}</small><b>{{ $d->day }}</b></div>
                        <div class="es-sem-evs">
                            @foreach ($delMes->get($d->toDateString(), []) as $p)
                                <a class="es-sem-ev" style="background: {{ $p->espacio->color }}" href="{{ route('marketing.espacios.publicacion', [$p->espacio_id, $p]) }}" title="{{ $p->espacio->nombre }} · {{ $p->titulo }}">
                                    <b>{{ $p->titulo }}</b><span>{{ $p->vence_en->format('H:i') }} · {{ $p->espacio->nombre }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endfor
            </div>
        @else
            @php $ini = $mes->copy()->startOfMonth()->startOfWeek(); $fin = $mes->copy()->endOfMonth()->endOfWeek(); @endphp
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
    @endif

    {{-- ===================== Ajustes ===================== --}}
    @if ($vista === 'ajustes')
        <form method="POST" action="{{ route('marketing.espacios.ajustes') }}" data-live="off" style="max-width:720px">
            @csrf @method('PUT')
            <div class="es-box">
                <h4>Notificaciones</h4>
                <label class="es-checks" style="font-size:14px"><span><input type="checkbox" name="correo" value="1" @checked($correo)> Recibir también por correo los avisos de los espacios</span></label>
                <p class="es-muted" style="margin:6px 0 0">La campana del sistema siempre te avisa. Esto solo apaga o prende los correos.</p>
            </div>
            <div class="es-box">
                <h4>Avisos por espacio</h4>
                <p class="es-muted" style="margin:0 0 8px">Un espacio silenciado no te manda avisos, pero sus tareas siguen en tus pendientes.</p>
                @forelse ($misEspacios as $e)
                    <label class="es-persona" style="cursor:pointer">
                        <span class="es-ico" style="background: {{ $e->color }}; width:30px; height:30px"></span>
                        <span style="flex:1">{{ $e->nombre }}</span>
                        <span class="es-checks"><span><input type="checkbox" name="silenciados[]" value="{{ $e->id }}" @checked($e->personas->first()?->pivot->silenciado)> Silenciar</span></span>
                    </label>
                @empty
                    <span class="es-muted">No estás en ningún espacio.</span>
                @endforelse
            </div>
            <div class="es-acciones" style="margin-top:12px"><button class="btn">Guardar ajustes</button></div>
        </form>
    @endif

    {{-- ===================== Unirse con código ===================== --}}
    <dialog class="es-dlg" id="esUnirse" style="width:min(460px, 94vw)">
        <form method="POST" action="{{ route('marketing.espacios.unirse') }}" data-live="off">
            @csrf
            <h3>Unirse a un espacio</h3>
            <p class="es-muted" style="margin:0 0 10px">Pide el código a un responsable del espacio. Lo ve en el tablón del espacio.</p>
            <input type="text" name="codigo" required maxlength="20" placeholder="Código del espacio" autocomplete="off" style="width:100%; font-size:18px; letter-spacing:.06em">
            @error('codigo')<p style="color:var(--danger); font-size:13px; margin:6px 0 0">{{ $message }}</p>@enderror
            <div class="es-acciones" style="margin-top:16px">
                <button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn">Unirse</button>
            </div>
        </form>
    </dialog>
    @error('codigo')
        @push('scripts')<script>document.getElementById('esUnirse').showModal();</script>@endpush
    @enderror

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
