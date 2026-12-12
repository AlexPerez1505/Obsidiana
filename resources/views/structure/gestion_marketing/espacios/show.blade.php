@extends('layouts.dashboard')
@section('title', $espacio->nombre)
@section('page-title', 'Espacios de trabajo')

{{--
    Un espacio de trabajo (como una clase): Tablón (avisos y lo nuevo),
    Trabajo (tareas, preguntas y materiales por módulo), Personas,
    Calificaciones (cada persona contra cada tarea) y Archivos.
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $yo = auth()->user();
        $ruta = fn ($t, $extra = []) => route('marketing.espacios.show', array_merge([$espacio, 'tab' => $t], $extra));
        $responsables = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'responsable')->sortBy('name');
        $miembros = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'miembro')->sortBy('name');
        $soyDelEspacio = $espacio->rolDe($yo) !== null;
        $icono = [
            'tarea' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'pregunta' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
            'material' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
            'aviso' => '<path d="M3 11l18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        ];
        $nombreTipo = ['tarea' => 'una tarea nueva', 'pregunta' => 'una pregunta nueva', 'material' => 'un material nuevo'];
        $tabs = ['tablon' => 'Tablón', 'trabajo' => 'Trabajo', 'personas' => 'Personas'] + ($gestiona ? ['entregas' => 'Calificaciones'] : []) + ['archivos' => 'Archivos'];
        $porRevisarAqui = $gestiona ? $entregas->flatten()->where('status', 'revision')->count() : 0;
        $foto = $espacio->portadaUrl();
        $estadoPub = function ($p) {
            if ($p->estado === 'borrador') return '<span class="es-estado-pub es-estado-pub--borrador">Borrador</span>';
            if ($p->estado === 'programada') return '<span class="es-estado-pub">Programada · '.e($p->publicar_en->translatedFormat('D j M, H:i')).'</span>';
            return '';
        };
    @endphp

    <x-ui.page-header :title="$espacio->nombre" :back="route('marketing.espacios.index')">
        <a class="es-icon-btn" style="width:36px; height:36px" href="{{ route('marketing.espacios.index', ['vista' => 'calendario', 'modo' => 'semana', 'espacio' => $espacio->id]) }}" title="Calendario del espacio" aria-label="Calendario"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></a>
        <a class="es-icon-btn" style="width:36px; height:36px" href="{{ $ruta('archivos') }}" title="Archivos del espacio" aria-label="Archivos"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></a>
        @if ($soyDelEspacio)
            <form method="POST" action="{{ route('marketing.espacios.silenciar', $espacio) }}" style="margin:0">@csrf
                <input type="hidden" name="silenciar" value="{{ $silenciado ? 0 : 1 }}">
                <button class="es-icon-btn" style="width:36px; height:36px; {{ $silenciado ? 'color:var(--danger)' : '' }}" title="{{ $silenciado ? 'Silenciado: toca para volver a recibir avisos' : 'Silenciar los avisos de este espacio' }}" aria-label="Silenciar">
                    @if ($silenciado)<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13.7 21a2 2 0 0 1-3.4 0M18.6 13A17.9 17.9 0 0 1 18 8M6.3 6.3A6 6 0 0 0 6 8c0 7-3 9-3 9h14M18 8a6 6 0 0 0-9.3-5M2 2l20 20"/></svg>
                    @else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>@endif
                </button>
            </form>
        @endif
        @if ($gestiona)
            <button type="button" class="es-icon-btn" style="width:36px; height:36px" onclick="document.getElementById('esEditar').showModal()" title="Ajustes del espacio" aria-label="Ajustes del espacio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></button>
        @endif
    </x-ui.page-header>

    <nav class="es-tabs" aria-label="Secciones del espacio">
        @foreach ($tabs as $clave => $txt)
            <a class="es-tab {{ $tab === $clave ? 'is-on' : '' }}" href="{{ $ruta($clave) }}">{{ $txt }}
                @if ($clave === 'entregas' && $porRevisarAqui)<b>{{ $porRevisarAqui }}</b>@endif
            </a>
        @endforeach
    </nav>

    {{-- ============================== TABLÓN ============================== --}}
    @if ($tab === 'tablon')
        <div class="es-banda {{ $foto ? 'has-foto' : '' }}" style="background-color: {{ $espacio->color }}; @if ($foto) background-image:url('{{ $foto }}'); @endif">
            @unless ($foto)@include('structure.gestion_marketing.espacios._ilustracion', ['tema' => $espacio->tema])@endunless
            <div>
                <h2>{{ $espacio->nombre }}</h2>
                @if ($espacio->descripcion)<p>{{ $espacio->descripcion }}</p>@endif
            </div>
            <button type="button" class="es-banda-info" onclick="document.getElementById('esInfo').showModal()" title="Información del espacio" aria-label="Información del espacio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg></button>
        </div>

        <div class="es-dos">
            <aside>
                @if ($gestiona)
                    <div class="es-box">
                        <h4>Código del espacio</h4>
                        @if ($espacio->codigo_activo)
                            <div class="es-codigo">{{ $espacio->codigo }}</div>
                            <p class="es-muted" style="margin:6px 0 0">Compártelo: quien lo escriba en «Unirse con código» entra como miembro.</p>
                        @else
                            <p class="es-muted" style="margin:0">Desactivado. Actívalo en los ajustes del espacio.</p>
                        @endif
                    </div>
                @endif
                <div class="es-box">
                    <h4>Próximas entregas</h4>
                    @forelse ($proximas as $p)
                        <a class="es-prox" href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}" style="text-decoration:none; color:inherit; font-size:13px; padding:4px 0">
                            <span>{{ $p->titulo }}</span><span>{{ $p->vence_en->translatedFormat('D j M') }}</span>
                        </a>
                    @empty
                        <span class="es-muted">¡Bien! No hay nada que entregar pronto.</span>
                    @endforelse
                    <a href="{{ $ruta('trabajo') }}" style="display:block; margin-top:10px; font-size:13px; font-weight:600">Ver todo</a>
                </div>
                @if ($soyDelEspacio && $misEntregas->isNotEmpty())
                    <div class="es-box">
                        <h4>Tu avance</h4>
                        @foreach (\App\Models\Task::ESTADOS_ENTREGA as $k => $txt)
                            @php $n = $misEntregas->filter(fn ($t) => $t->estadoEntrega() === $k)->count(); @endphp
                            @if ($n)<div class="es-prox" style="font-size:13px; padding:3px 0"><span>{{ $txt }}</span><span>{{ $n }}</span></div>@endif
                        @endforeach
                        <a href="{{ route('marketing.espacios.mitrabajo', $espacio) }}" style="display:block; margin-top:8px; font-size:13px; font-weight:600">Ver tu trabajo</a>
                    </div>
                @endif
            </aside>

            <section>
                {{-- Dejar un aviso: cualquiera del espacio. --}}
                <details class="es-post" style="padding:0" @if ($errors->has('instrucciones')) open @endif>
                    <summary style="list-style:none; display:flex; gap:12px; align-items:center; padding:14px 16px; cursor:pointer; color:var(--muted); font-size:14px">
                        @include('structure.gestion_marketing.espacios._avatar', ['u' => $yo]) Anuncia algo a tu espacio…
                    </summary>
                    <form method="POST" action="{{ route('marketing.espacios.publicar', $espacio) }}" enctype="multipart/form-data" data-live="off" style="padding:0 16px 14px">
                        @csrf
                        <input type="hidden" name="tipo" value="aviso">
                        <textarea name="instrucciones" rows="4" placeholder="Escribe el aviso…" style="width:100%" required></textarea>
                        <div style="display:flex; gap:8px; align-items:center; margin-top:8px; flex-wrap:wrap">
                            <input type="file" name="archivos[]" multiple style="font-size:12px; flex:1; min-width:200px">
                            <input type="url" name="enlaces[]" placeholder="Enlace (opcional)" style="flex:1; min-width:200px">
                        </div>
                        <div class="es-acciones" style="margin-top:10px">
                            <button type="button" class="btn btn--ghost" onclick="this.closest('details').open=false">Cancelar</button>
                            <button type="submit" class="btn">Publicar</button>
                        </div>
                    </form>
                </details>

                @forelse ($publicaciones as $p)
                    @if ($p->tipo === 'aviso')
                        <article class="es-post">
                            <div class="es-post-cab">
                                @include('structure.gestion_marketing.espacios._avatar', ['u' => $p->autor])
                                <div style="flex:1"><b>{{ $p->autor?->name ?? 'Alguien' }}</b><small>{{ $p->created_at->translatedFormat('j M, H:i') }}</small></div>
                                @if ($gestiona || (int) $p->created_by === (int) $yo->id)
                                    <form method="POST" action="{{ route('marketing.espacios.borrar', [$espacio, $p]) }}" data-confirm="¿Eliminar este aviso y sus comentarios?" style="margin:0">@csrf @method('DELETE')
                                        <button class="es-icon-btn" title="Eliminar" aria-label="Eliminar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                                    </form>
                                @endif
                            </div>
                            <div class="es-post-txt">{{ $p->instrucciones }}</div>
                            @if ($p->adjuntos)<div style="padding:0 16px 10px">@include('structure.gestion_marketing.espacios._adjuntos', ['lista' => $p->adjuntos])</div>@endif
                            @include('structure.gestion_marketing.espacios._comentarios', ['p' => $p])
                        </article>
                    @elseif ($p->publicada())
                        <article class="es-post">
                            <a class="es-post-link" href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}">
                                <span class="es-ico" style="background: {{ $p->tipo === 'material' ? '#64748b' : $espacio->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono[$p->tipo] !!}</svg></span>
                                <span class="es-item-t">
                                    <b><x-ui.usuario :u="$p->autor" vacio="Alguien" /> publicó {{ $nombreTipo[$p->tipo] }}: {{ $p->titulo }}</b>
                                    <small>{{ $p->created_at->translatedFormat('j M, H:i') }}@if ($p->vence_en) · entrega {{ $p->vence_en->translatedFormat('D j M, H:i') }}@endif @if ($p->comentarios_count) · {{ $p->comentarios_count }} {{ $p->comentarios_count === 1 ? 'comentario' : 'comentarios' }}@endif</small>
                                </span>
                                @if ($t = $misEntregas->get($p->id))@include('structure.gestion_marketing.espacios._chip', ['t' => $t])@endif
                            </a>
                        </article>
                    @endif
                @empty
                    <div class="es-vacio-g"><b>Aquí se ve lo que pasa en el espacio</b>Avisos, tareas nuevas, preguntas y materiales.</div>
                @endforelse
            </section>
        </div>
    @endif

    {{-- ============================== TRABAJO ============================== --}}
    @if ($tab === 'trabajo')
        @php
            $filtroMod = request('modulo');
            $trabajo = $publicaciones->whereIn('tipo', ['tarea', 'pregunta', 'material'])->sortBy('orden');
            $sinModulo = $trabajo->whereNull('modulo_id');
            $verMods = collect([null])->merge($modulos)->filter(fn ($m) => ! $filtroMod || ($m && (string) $m->id === (string) $filtroMod));
        @endphp
        <div class="es-barra">
            @if ($gestiona)
                <details class="es-menu">
                    <summary class="btn">+ Crear</summary>
                    <div class="es-menu-l">
                        <a href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'tarea', 'modulo' => $filtroMod]) }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono['tarea'] !!}</svg>Tarea</a>
                        <a href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'pregunta', 'modulo' => $filtroMod]) }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono['pregunta'] !!}</svg>Pregunta</a>
                        <a href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'material', 'modulo' => $filtroMod]) }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono['material'] !!}</svg>Material</a>
                        <a href="{{ route('marketing.espacios.reutilizar', $espacio) }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>Reutilizar publicación</a>
                        <hr>
                        <button type="button" onclick="document.getElementById('esNuevoMod').showModal(); this.closest('details').open=false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg>Módulo (tema)</button>
                    </div>
                </details>
            @endif
            @if ($soyDelEspacio)
                <a class="btn btn--ghost" href="{{ route('marketing.espacios.mitrabajo', $espacio) }}">Ver tu trabajo</a>
            @endif
            <div class="es-der">
                @if ($modulos->isNotEmpty())
                    <form method="GET" data-live="off" style="margin:0">
                        <input type="hidden" name="tab" value="trabajo">
                        <select name="modulo" onchange="this.form.submit()" aria-label="Filtro por módulo">
                            <option value="">Todos los módulos</option>
                            @foreach ($modulos as $m)<option value="{{ $m->id }}" @selected((string) $filtroMod === (string) $m->id)>{{ $m->nombre }}</option>@endforeach
                        </select>
                    </form>
                @endif
                <button type="button" class="btn btn--ghost" data-es-plegar data-abierto="1">Contraer todo</button>
            </div>
        </div>

        @if ($trabajo->isEmpty() && $modulos->isEmpty())
            <div class="es-vacio-g"><b>Todavía no hay trabajo</b>{{ $gestiona ? 'Crea módulos (Flyers, Videos, Congreso…) y asigna tareas, preguntas o comparte materiales.' : 'Cuando te asignen tareas, aparecerán aquí.' }}</div>
        @endif

        @foreach ($verMods as $m)
            @php $items = $m ? $trabajo->where('modulo_id', $m->id) : $sinModulo; @endphp
            @continue(! $m && $items->isEmpty())
            <details class="es-mod" open data-es-mod>
                <summary class="es-mod-cab">
                    <h3>{{ $m?->nombre ?? 'Sin módulo' }}</h3>
                    @if ($m && $gestiona)
                        <a class="es-icon-btn" href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'tarea', 'modulo' => $m->id]) }}" title="Agregar tarea a este módulo" aria-label="Agregar tarea"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg></a>
                        @foreach ([-1 => 'M18 15l-6-6-6 6', 1 => 'M6 9l6 6 6-6'] as $dir => $d)
                            <form method="POST" action="{{ route('marketing.espacios.modulos.update', [$espacio, $m]) }}" style="margin:0">@csrf @method('PUT')<input type="hidden" name="mover" value="{{ $dir }}">
                                <button class="es-icon-btn" title="{{ $dir < 0 ? 'Subir' : 'Bajar' }}" aria-label="{{ $dir < 0 ? 'Subir' : 'Bajar' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="{{ $d }}"/></svg></button>
                            </form>
                        @endforeach
                        <button type="button" class="es-icon-btn" title="Renombrar" aria-label="Renombrar" onclick="document.getElementById('esMod{{ $m->id }}').showModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></button>
                        <form method="POST" action="{{ route('marketing.espacios.modulos.destroy', [$espacio, $m]) }}" style="margin:0" data-confirm="¿Eliminar el módulo «{{ $m->nombre }}»? Sus tareas y materiales no se borran: quedan sin módulo.">@csrf @method('DELETE')
                            <button class="es-icon-btn" title="Eliminar módulo" aria-label="Eliminar módulo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                        </form>
                    @endif
                </summary>
                @if ($m && $gestiona)
                    <dialog class="es-dlg" id="esMod{{ $m->id }}">
                        <form method="POST" action="{{ route('marketing.espacios.modulos.update', [$espacio, $m]) }}" data-live="off">@csrf @method('PUT')
                            <h3>Renombrar módulo</h3>
                            <input type="text" name="nombre" value="{{ $m->nombre }}" required maxlength="120" style="width:100%">
                            <div class="es-acciones" style="margin-top:14px"><button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button><button class="btn">Guardar</button></div>
                        </form>
                    </dialog>
                @endif
                @forelse ($items as $p)
                    @php
                        $mia = $misEntregas->get($p->id);
                        $de = $entregas->get($p->id, collect());
                        $url = route('marketing.espacios.publicacion', [$espacio, $p]);
                    @endphp
                    <details class="es-it">
                        <summary class="es-item">
                            <span class="es-ico" style="background: {{ $p->tipo === 'material' ? '#64748b' : $espacio->color }}; {{ $p->publicada() ? '' : 'opacity:.55' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono[$p->tipo] !!}</svg></span>
                            <span class="es-item-t"><b>{{ $p->titulo }}</b>
                                <small>{{ \App\Models\MkPublicacion::TIPOS[$p->tipo] }}@if ($p->categoria && $p->tipo === 'tarea') · {{ $p->categoria }}@endif @if ($p->puntos) · {{ $p->puntos }} puntos @endif</small></span>
                            <span class="es-item-r">
                                {!! $estadoPub($p) !!}
                                @if ($p->publicada() && $p->asignable())
                                    @if ($mia)@include('structure.gestion_marketing.espacios._chip', ['t' => $mia])<br>@endif
                                    {{ $p->vence_en ? 'Fecha de entrega: '.$p->vence_en->translatedFormat('j M, H:i') : 'Sin fecha de entrega' }}
                                @elseif ($p->publicada())
                                    Publicado {{ $p->created_at->translatedFormat('j M') }}
                                @endif
                            </span>
                        </summary>
                        <div class="es-it-cuerpo">
                            <div class="es-it-meta">
                                <span>{{ $p->publicada() ? 'Publicado: '.$p->created_at->translatedFormat('j M Y, H:i') : ($p->estado === 'programada' ? 'Se publica: '.$p->publicar_en->translatedFormat('l j M, H:i') : 'Borrador: solo lo ven los responsables') }}</span>
                                @if ($p->asignable() && $p->publicada())
                                    @if ($gestiona && $de->isNotEmpty())
                                        <span style="display:flex; gap:16px; color:var(--text)">
                                            @if ($p->tipo === 'tarea')<span><b style="font-size:18px">{{ $de->where('status', 'revision')->count() }}</b> por revisar</span>@endif
                                            <span><b style="font-size:18px">{{ $de->whereIn('status', ['revision', 'completada'])->count() }}</b> {{ $p->esPregunta() ? 'respondieron' : 'entregadas' }}</span>
                                            <span><b style="font-size:18px">{{ $de->count() }}</b> asignadas</span>
                                        </span>
                                    @elseif ($mia)
                                        <span>{{ \App\Models\Task::ESTADOS_ENTREGA[$mia->estadoEntrega()] }}@if ($mia->entregadaTarde()) con retraso @endif @if ($nota = $mia->calificacionTexto()) · <b class="es-nota">{{ $nota }}</b>@endif</span>
                                    @endif
                                @endif
                            </div>
                            @if ($p->instrucciones)<p>{{ \Illuminate\Support\Str::limit($p->instrucciones, 280) }}</p>@endif
                            @if ($p->adjuntos)@include('structure.gestion_marketing.espacios._adjuntos', ['lista' => $p->adjuntos])@endif
                            <div class="es-it-pie">
                                <a href="{{ $url }}" style="font-weight:600">{{ $p->tipo === 'material' ? 'Ver material' : ($gestiona ? ($p->esPregunta() ? 'Ver respuestas' : 'Ver tarea y entregas') : ($p->esPregunta() ? 'Responder' : 'Ver instrucciones')) }}</a>
                                @if ($gestiona && ! $p->publicada())
                                    <form method="POST" action="{{ route('marketing.espacios.publicarAhora', [$espacio, $p]) }}" style="margin:0" data-confirm="¿Publicar «{{ $p->titulo }}» ahora?{{ $p->asignable() ? ' Se asigna y se avisa a las personas.' : '' }}">@csrf
                                        <button class="btn btn--ghost">Publicar ahora</button>
                                    </form>
                                    <a href="{{ route('marketing.espacios.editar', [$espacio, $p]) }}">Editar</a>
                                @endif
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="es-muted" style="padding:6px 8px">Sin tareas ni materiales en este módulo.</p>
                @endforelse
            </details>
        @endforeach

        @if ($gestiona)
            <dialog class="es-dlg" id="esNuevoMod" style="width:min(460px, 94vw)">
                <form method="POST" action="{{ route('marketing.espacios.modulos.store', $espacio) }}" data-live="off">@csrf
                    <h3>Módulo nuevo</h3>
                    <p class="es-muted" style="margin:0 0 10px">Agrupa el trabajo por tema: Flyers de enero, Reels, Congreso FEMECOG…</p>
                    <input type="text" name="nombre" required maxlength="120" placeholder="Nombre del módulo" style="width:100%">
                    <div class="es-acciones" style="margin-top:14px"><button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button><button class="btn">Agregar</button></div>
                </form>
            </dialog>
        @endif
    @endif

    {{-- ============================== PERSONAS ============================== --}}
    @if ($tab === 'personas')
        <div style="max-width:860px; margin:0 auto">
            @foreach (['Responsables' => $responsables, 'Miembros' => $miembros] as $titulo => $lista)
                <div class="es-gente-cab" style="{{ $loop->first ? '' : 'margin-top:28px' }}">
                    <h3>{{ $titulo }}</h3>
                    <span>{{ $lista->count() }} {{ $lista->count() === 1 ? 'persona' : 'personas' }}</span>
                    @if ($gestiona)
                        <button type="button" class="es-icon-btn" onclick="document.getElementById('esGente').showModal()" title="Agregar personas" aria-label="Agregar personas"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></button>
                    @endif
                </div>
                <div class="es-lista-gente">
                    @forelse ($lista as $usr)
                        <div class="es-persona">
                            @include('structure.gestion_marketing.espacios._avatar', ['u' => $usr])
                            <span>{{ $usr->name }}<small>{{ $usr->email }}</small></span>
                            @if ($gestiona)
                                <span class="es-persona-acc">
                                    <a class="btn btn--ghost" href="{{ route('marketing.espacios.trabajo', [$espacio, $usr]) }}">Ver trabajo</a>
                                    <form method="POST" action="{{ route('marketing.espacios.personas.quitar', [$espacio, $usr]) }}" style="margin:0" data-confirm="¿Quitar a {{ $usr->name }} del espacio? Sus entregas se conservan.">@csrf @method('DELETE')
                                        <button class="es-icon-btn" title="Quitar del espacio" aria-label="Quitar del espacio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                                    </form>
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="es-muted" style="padding:10px 4px">{{ $titulo === 'Miembros' ? 'Nadie todavía. Agrégalos o compárteles el código del espacio.' : 'Nadie todavía.' }}</p>
                    @endforelse
                </div>
            @endforeach
            @error('personas')<p style="color:var(--danger)">{{ $message }}</p>@enderror
        </div>

        @if ($gestiona)
            <dialog class="es-dlg" id="esGente" style="width:min(760px, 96vw)">
                <form method="POST" action="{{ route('marketing.espacios.personas', $espacio) }}" data-live="off">
                    @csrf @method('PUT')
                    <h3>Personas del espacio</h3>
                    <div class="es-fila" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr))">
                        <div>
                            <span style="display:block; font-weight:600; font-size:13px; margin-bottom:6px">Responsables <span class="es-muted">· asignan y revisan</span></span>
                            @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'responsables', 'marcados' => $responsables->pluck('id')->all()])
                        </div>
                        <div>
                            <span style="display:block; font-weight:600; font-size:13px; margin-bottom:6px">Miembros <span class="es-muted">· reciben tareas</span></span>
                            @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'miembros', 'marcados' => $miembros->pluck('id')->all()])
                        </div>
                    </div>
                    <p class="es-muted">Quien quede en las dos listas se queda como responsable. A quien se quita no se le borran sus entregas.</p>
                    <div class="es-acciones" style="margin-top:12px">
                        <button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button>
                        <button class="btn">Guardar personas</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif

    {{-- ============================== CALIFICACIONES ============================== --}}
    @if ($tab === 'entregas' && $gestiona)
        @php $cols = $publicaciones->filter(fn ($p) => $p->asignable() && $p->publicada())->sortByDesc(fn ($p) => $p->vence_en ?? $p->created_at)->values(); @endphp
        @if ($cols->isEmpty() || $espacio->personas->isEmpty())
            <div class="es-vacio-g"><b>Aún no hay entregas</b>Aquí verás a cada persona contra cada tarea: quién entregó, quién va tarde, su calificación y qué falta revisar.</div>
        @else
            @php
                $todas = $entregas->flatten();
                $gente = $miembros->merge($responsables->filter(fn ($r) => $todas->contains('user_id', $r->id)));
            @endphp
            <div class="es-scroll">
                <table class="es-tabla">
                    <thead>
                        <tr>
                            <th>Persona</th>
                            <th style="text-align:center">Promedio</th>
                            @foreach ($cols as $p)
                                <th title="{{ $p->titulo }}"><a href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}" style="color:inherit">{{ \Illuminate\Support\Str::limit($p->titulo, 22) }}</a><br><span style="font-weight:400">{{ $p->vence_en?->translatedFormat('j M') ?? 'Sin fecha' }}@if ($p->puntos) · de {{ $p->puntos }}@endif</span></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($gente as $usr)
                            @php
                                $suyas = $todas->where('user_id', $usr->id)->filter(fn ($t) => $t->calificacion !== null && $t->publicacion?->puntos);
                                $prom = $suyas->isNotEmpty() ? round($suyas->avg(fn ($t) => $t->calificacion / $t->publicacion->puntos * 100)) : null;
                            @endphp
                            <tr>
                                <td><a href="{{ route('marketing.espacios.trabajo', [$espacio, $usr]) }}" style="display:flex; gap:8px; align-items:center; color:inherit">@include('structure.gestion_marketing.espacios._avatar', ['u' => $usr]){{ $usr->name }}</a></td>
                                <td style="text-align:center">@if ($prom !== null)<b>{{ $prom }}%</b>@else<span class="es-muted">—</span>@endif</td>
                                @foreach ($cols as $p)
                                    @php $t = $entregas->get($p->id, collect())->firstWhere('user_id', $usr->id); @endphp
                                    <td>
                                        @if ($t)
                                            <a href="{{ route('marketing.espacios.publicacion', [$espacio, $p, 'entrega' => $t->id]) }}">
                                                @if ($nota = $t->calificacionTexto())
                                                    <span class="es-nota">{{ $nota }}</span>@if ($t->entregadaTarde())<br><span class="es-tarde">con retraso</span>@endif
                                                @else
                                                    @include('structure.gestion_marketing.espacios._chip', ['t' => $t])
                                                @endif
                                            </a>
                                        @else
                                            <span class="es-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="es-muted">«—» = no se le asignó. Toca una celda para revisar, aprobar o calificar. El promedio cuenta solo lo calificado.</p>
        @endif
    @endif

    {{-- ============================== ARCHIVOS ============================== --}}
    @if ($tab === 'archivos')
        @php
            $tipoDe = function ($a) {
                if (($a['tipo'] ?? '') === 'enlace') return 'enlace';
                $m = $a['mime'] ?? '';
                return str_starts_with($m, 'image/') ? 'imagen' : (str_starts_with($m, 'video/') ? 'video' : 'documento');
            };
            $cuenta = $archivos->groupBy($tipoDe)->map->count();
        @endphp
        <div class="es-sub">
            <div class="es-seg" data-es-arch-f>
                <a href="#" class="is-on" data-f="">Todo ({{ $archivos->count() }})</a>
                @foreach (['imagen' => 'Imágenes', 'video' => 'Videos', 'documento' => 'Documentos', 'enlace' => 'Enlaces'] as $k => $txt)
                    @if ($cuenta->get($k))<a href="#" data-f="{{ $k }}">{{ $txt }} ({{ $cuenta->get($k) }})</a>@endif
                @endforeach
            </div>
            <input type="search" placeholder="Buscar archivo…" data-es-arch-q style="margin-left:auto; min-width:220px">
        </div>
        @if ($archivos->isEmpty())
            <div class="es-vacio-g"><b>La carpeta está vacía</b>Aquí se juntan los archivos de avisos, tareas, materiales y {{ $gestiona ? 'todas las entregas' : 'tus entregas' }}.</div>
        @else
            <div class="es-arch">
                @foreach ($archivos as $a)
                    @php
                        $tipo = $tipoDe($a);
                        $href = $tipo === 'enlace' ? $a['url'] : \Illuminate\Support\Facades\Storage::disk('public')->url($a['ruta']);
                        $ext = $tipo === 'enlace' ? 'web' : pathinfo($a['nombre'] ?? $a['ruta'], PATHINFO_EXTENSION);
                    @endphp
                    <div class="es-arch-i" data-t="{{ $tipo }}" data-q="{{ mb_strtolower(($a['nombre'] ?? '').' '.$a['origen'].' '.($a['quien'] ?? '')) }}">
                        <a class="es-arch-vista" href="{{ $href }}" target="_blank" rel="noopener">
                            @if ($tipo === 'imagen')<img src="{{ $href }}" alt="" loading="lazy">@else{{ \Illuminate\Support\Str::limit($ext, 4, '') }}@endif
                        </a>
                        <div class="es-arch-txt">
                            <b title="{{ $a['nombre'] ?? '' }}">{{ $a['nombre'] ?? $href }}</b>
                            <a href="{{ $a['url_origen'] }}" title="{{ $a['origen'] }}">{{ $a['origen'] }}</a>
                            <span class="es-muted" style="font-size:11px">{{ $a['quien'] }} · {{ $a['fecha']?->translatedFormat('j M Y') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Información del espacio --}}
    <dialog class="es-dlg" id="esInfo" style="width:min(480px, 94vw)">
        <div style="padding:22px 24px">
            <h3>{{ $espacio->nombre }}</h3>
            @if ($espacio->descripcion)<p style="margin:0 0 12px">{{ $espacio->descripcion }}</p>@endif
            <div class="es-muted" style="display:grid; grid-template-columns:120px 1fr; gap:6px 10px; font-size:13px">
                <span>Responsables</span><span style="color:var(--text)">{{ $responsables->pluck('name')->implode(', ') ?: '—' }}</span>
                <span>Miembros</span><span style="color:var(--text)">{{ $miembros->count() }}</span>
                <span>Creado</span><span style="color:var(--text)">{{ $espacio->created_at->translatedFormat('j \d\e F Y') }}@if ($espacio->creador) por <x-ui.usuario :u="$espacio->creador" />@endif</span>
                @if ($gestiona && $espacio->codigo_activo)<span>Código</span><span class="es-codigo" style="font-size:16px">{{ $espacio->codigo }}</span>@endif
            </div>
            <div class="es-acciones" style="margin-top:16px"><button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cerrar</button></div>
        </div>
    </dialog>

    @if ($gestiona)
        <dialog class="es-dlg" id="esEditar">
            <form method="POST" action="{{ route('marketing.espacios.update', $espacio) }}" enctype="multipart/form-data" data-live="off">
                @csrf @method('PUT')
                <h3>Ajustes del espacio</h3>
                @include('structure.gestion_marketing.espacios._form_espacio', ['e' => $espacio])
                <div class="es-acciones" style="margin-top:16px">
                    <button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button>
                    <button type="submit" class="btn">Guardar</button>
                </div>
            </form>
            <form method="POST" action="{{ route('marketing.espacios.archivar', $espacio) }}" style="padding:0 24px 20px; margin:0"
                  data-confirm="{{ $espacio->archivado ? '¿Restaurar este espacio?' : '¿Archivar «'.$espacio->nombre.'»? Deja de aparecer en la portada y en los pendientes. Se puede restaurar desde «Archivados».' }}">
                @csrf<button type="submit" class="btn btn--ghost" style="color:var(--danger)">{{ $espacio->archivado ? 'Restaurar espacio' : 'Archivar espacio' }}</button>
            </form>
        </dialog>
    @endif

    @push('scripts')
    <script>
    (function () {
        document.addEventListener('click', function (e) {
            // Contraer / expandir todos los módulos.
            var b = e.target.closest('[data-es-plegar]');
            if (b) {
                var abrir = b.dataset.abierto === '0';
                document.querySelectorAll('[data-es-mod]').forEach(function (d) { d.open = abrir; });
                b.dataset.abierto = abrir ? '1' : '0';
                b.textContent = abrir ? 'Contraer todo' : 'Expandir todo';
                return;
            }
            // Filtro de la carpeta de archivos.
            var f = e.target.closest('[data-es-arch-f] a');
            if (f) {
                e.preventDefault();
                f.parentNode.querySelectorAll('a').forEach(function (a) { a.classList.toggle('is-on', a === f); });
                filtrar();
            }
            // Cerrar el menú «Crear» al tocar fuera.
            document.querySelectorAll('details.es-menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
        });
        document.addEventListener('input', function (e) { if (e.target.matches('[data-es-arch-q]')) filtrar(); });
        function filtrar() {
            var on = document.querySelector('[data-es-arch-f] a.is-on');
            var t = on ? on.dataset.f : '';
            var q = ((document.querySelector('[data-es-arch-q]') || {}).value || '').trim().toLowerCase();
            document.querySelectorAll('.es-arch-i').forEach(function (i) {
                i.hidden = !!((t && i.dataset.t !== t) || (q && !i.dataset.q.includes(q)));
            });
        }
    })();
    </script>
    @endpush
@endsection
