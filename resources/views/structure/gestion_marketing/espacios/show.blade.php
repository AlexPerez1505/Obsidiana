@extends('layouts.dashboard')
@section('title', $espacio->nombre)
@section('page-title', 'Espacios de trabajo')

{{--
    Un espacio de trabajo: Tablón (avisos y lo nuevo), Trabajo (tareas y
    materiales por módulo), Personas y Entregas (quién entregó qué).
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $ruta = fn ($t) => route('marketing.espacios.show', [$espacio, 'tab' => $t]);
        $responsables = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'responsable')->sortBy('name');
        $miembros = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'miembro')->sortBy('name');
        $tareas = $publicaciones->where('tipo', 'tarea');
        $icono = [
            'tarea' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'material' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
            'aviso' => '<path d="M3 11l18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        ];
        $tabs = ['tablon' => 'Tablón', 'trabajo' => 'Trabajo', 'personas' => 'Personas'] + ($gestiona ? ['entregas' => 'Entregas'] : []);
        $porRevisarAqui = $gestiona ? $entregas->flatten()->where('status', 'revision')->count() : 0;
    @endphp

    <x-ui.page-header :title="$espacio->nombre" :back="route('marketing.espacios.index')" />

    <nav class="es-tabs" aria-label="Secciones del espacio">
        @foreach ($tabs as $clave => $txt)
            <a class="es-tab {{ $tab === $clave ? 'is-on' : '' }}" href="{{ $ruta($clave) }}">{{ $txt }}
                @if ($clave === 'entregas' && $porRevisarAqui)<b>{{ $porRevisarAqui }}</b>@endif
            </a>
        @endforeach
    </nav>

    {{-- ============================== TABLÓN ============================== --}}
    @if ($tab === 'tablon')
        <div class="es-banda" style="background: {{ $espacio->color }}">
            <div>
                <h2>{{ $espacio->nombre }}</h2>
                @if ($espacio->descripcion)<p>{{ $espacio->descripcion }}</p>@endif
            </div>
            @if ($gestiona)
                <div style="display:flex; gap:8px">
                    <button type="button" class="btn" onclick="document.getElementById('esEditar').showModal()">Editar</button>
                    <form method="POST" action="{{ route('marketing.espacios.archivar', $espacio) }}" style="margin:0"
                          data-confirm="{{ $espacio->archivado ? '¿Restaurar este espacio?' : '¿Archivar «'.$espacio->nombre.'»? Deja de aparecer en la portada y en los pendientes. Se puede restaurar desde «Archivados».' }}">
                        @csrf<button type="submit" class="btn">{{ $espacio->archivado ? 'Restaurar' : 'Archivar' }}</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="es-dos">
            <aside>
                <div class="es-box">
                    <h4>Próximas entregas</h4>
                    @forelse ($proximas as $p)
                        <a class="es-prox" href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}" style="text-decoration:none; color:inherit; font-size:13px; padding:4px 0">
                            <span>{{ $p->titulo }}</span><span>{{ $p->vence_en->translatedFormat('D j M') }}</span>
                        </a>
                    @empty
                        <span class="es-muted">Nada para esta semana.</span>
                    @endforelse
                    <a href="{{ $ruta('trabajo') }}" style="display:block; margin-top:10px; font-size:13px; font-weight:600">Ver todo el trabajo</a>
                </div>
                @if (! $gestiona && $misEntregas->isNotEmpty())
                    <div class="es-box">
                        <h4>Tu avance</h4>
                        @foreach (\App\Models\Task::ESTADOS_ENTREGA as $k => $txt)
                            @php $n = $misEntregas->filter(fn ($t) => $t->estadoEntrega() === $k)->count(); @endphp
                            @if ($n)<div class="es-prox" style="font-size:13px; padding:3px 0"><span>{{ $txt }}</span><span>{{ $n }}</span></div>@endif
                        @endforeach
                    </div>
                @endif
            </aside>

            <section>
                {{-- Dejar un aviso: cualquiera del espacio. --}}
                <form method="POST" action="{{ route('marketing.espacios.publicar', $espacio) }}" class="es-post" enctype="multipart/form-data" data-live="off" style="padding:12px 16px">
                    @csrf
                    <input type="hidden" name="tipo" value="aviso">
                    <div style="display:flex; gap:10px; align-items:flex-start">
                        @include('structure.gestion_marketing.espacios._avatar', ['u' => auth()->user()])
                        <textarea name="instrucciones" rows="2" placeholder="Anuncia algo a tu espacio…" style="flex:1" required></textarea>
                    </div>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:8px; flex-wrap:wrap">
                        <input type="file" name="archivos[]" multiple style="font-size:12px; flex:1; min-width:200px">
                        <input type="url" name="enlaces[]" placeholder="Enlace (opcional)" style="flex:1; min-width:200px">
                        <button type="submit" class="btn">Publicar</button>
                    </div>
                </form>

                @forelse ($publicaciones as $p)
                    @if ($p->tipo === 'aviso')
                        <article class="es-post">
                            <div class="es-post-cab">
                                @include('structure.gestion_marketing.espacios._avatar', ['u' => $p->autor])
                                <div style="flex:1"><b>{{ $p->autor?->name ?? 'Alguien' }}</b><small>{{ $p->created_at->translatedFormat('j M, H:i') }}</small></div>
                                @if ($gestiona || (int) $p->created_by === (int) auth()->id())
                                    <form method="POST" action="{{ route('marketing.espacios.borrar', [$espacio, $p]) }}" data-confirm="¿Eliminar este aviso y sus comentarios?" style="margin:0">@csrf @method('DELETE')
                                        <button class="es-icon-btn" title="Eliminar" aria-label="Eliminar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                                    </form>
                                @endif
                            </div>
                            <div class="es-post-txt">{{ $p->instrucciones }}</div>
                            @if ($p->adjuntos)<div style="padding:0 16px 10px">@include('structure.gestion_marketing.espacios._adjuntos', ['lista' => $p->adjuntos])</div>@endif
                            @include('structure.gestion_marketing.espacios._comentarios', ['p' => $p])
                        </article>
                    @else
                        <article class="es-post">
                            <a class="es-post-link" href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}">
                                <span class="es-ico" style="background: {{ $espacio->color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono[$p->tipo] !!}</svg></span>
                                <span class="es-item-t">
                                    <b>{{ $p->autor?->name ?? 'Alguien' }} publicó {{ $p->tipo === 'tarea' ? 'una tarea nueva' : 'un material nuevo' }}: {{ $p->titulo }}</b>
                                    <small>{{ $p->created_at->translatedFormat('j M, H:i') }}@if ($p->vence_en) · entrega {{ $p->vence_en->translatedFormat('D j M, H:i') }}@endif @if ($p->comentarios_count) · {{ $p->comentarios_count }} {{ $p->comentarios_count === 1 ? 'comentario' : 'comentarios' }}@endif</small>
                                </span>
                                @if ($t = $misEntregas->get($p->id))@include('structure.gestion_marketing.espacios._chip', ['t' => $t])@endif
                            </a>
                        </article>
                    @endif
                @empty
                    <div class="es-vacio-g"><b>Aquí se ve lo que pasa en el espacio</b>Avisos, tareas nuevas y materiales.</div>
                @endforelse
            </section>
        </div>
    @endif

    {{-- ============================== TRABAJO ============================== --}}
    @if ($tab === 'trabajo')
        @if ($gestiona)
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; align-items:center">
                <a class="btn" href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'tarea']) }}">+ Tarea</a>
                <a class="btn btn--ghost" href="{{ route('marketing.espacios.nueva', [$espacio, 'tipo' => 'material']) }}">+ Material</a>
                <form method="POST" action="{{ route('marketing.espacios.modulos.store', $espacio) }}" style="display:flex; gap:6px; margin:0 0 0 auto" data-live="off">
                    @csrf
                    <input type="text" name="nombre" placeholder="Nuevo módulo (ej. Flyers de enero)" maxlength="120" required style="min-width:240px">
                    <button type="submit" class="btn btn--ghost" style="white-space:nowrap">+ Módulo</button>
                </form>
            </div>
        @endif

        @php
            $trabajo = $publicaciones->whereIn('tipo', ['tarea', 'material'])->sortBy('orden');
            $sinModulo = $trabajo->whereNull('modulo_id');
        @endphp
        @if ($trabajo->isEmpty() && $modulos->isEmpty())
            <div class="es-vacio-g"><b>Todavía no hay trabajo</b>{{ $gestiona ? 'Crea módulos (Flyers, Videos, Congreso…) y asigna tareas o comparte materiales.' : 'Cuando te asignen tareas, aparecerán aquí.' }}</div>
        @endif

        @foreach (collect([null])->merge($modulos) as $m)
            @php $items = $m ? $trabajo->where('modulo_id', $m->id) : $sinModulo; @endphp
            @continue(! $m && $items->isEmpty())
            <section class="es-mod">
                @if ($m)
                    <div class="es-mod-cab">
                        <h3>{{ $m->nombre }}</h3>
                        @if ($gestiona)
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
                            <dialog class="es-dlg" id="esMod{{ $m->id }}">
                                <form method="POST" action="{{ route('marketing.espacios.modulos.update', [$espacio, $m]) }}" data-live="off">@csrf @method('PUT')
                                    <h3>Renombrar módulo</h3>
                                    <input type="text" name="nombre" value="{{ $m->nombre }}" required maxlength="120" style="width:100%">
                                    <div class="es-acciones" style="margin-top:14px"><button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button><button class="btn">Guardar</button></div>
                                </form>
                            </dialog>
                        @endif
                    </div>
                @endif
                @forelse ($items as $p)
                    @php
                        $mia = $misEntregas->get($p->id);
                        $de = $entregas->get($p->id, collect());
                    @endphp
                    <a class="es-item" href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}">
                        <span class="es-ico" style="background: {{ $p->tipo === 'tarea' ? $espacio->color : '#64748b' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icono[$p->tipo] !!}</svg></span>
                        <span class="es-item-t"><b>{{ $p->titulo }}</b>
                            <small>{{ $p->tipo === 'tarea' ? 'Tarea' : 'Material' }}@if ($p->categoria) · {{ $p->categoria }}@endif · publicado {{ $p->created_at->translatedFormat('j M') }}</small></span>
                        <span class="es-item-r">
                            @if ($p->tipo === 'tarea')
                                @if ($gestiona && $de->isNotEmpty())
                                    <b style="color:var(--text)">{{ $de->whereIn('status', ['revision', 'completada'])->count() }}</b> de {{ $de->count() }} entregadas
                                    @if ($n = $de->where('status', 'revision')->count())<br><span class="es-chip es-chip--entregada">{{ $n }} por revisar</span>@endif
                                @elseif ($mia)
                                    @include('structure.gestion_marketing.espacios._chip', ['t' => $mia])
                                @endif
                                <br>{{ $p->vence_en ? 'Entrega '.$p->vence_en->translatedFormat('D j M, H:i') : 'Sin fecha' }}
                            @endif
                        </span>
                    </a>
                @empty
                    <p class="es-muted" style="padding:6px 8px">Sin tareas ni materiales en este módulo.</p>
                @endforelse
            </section>
        @endforeach
    @endif

    {{-- ============================== PERSONAS ============================== --}}
    @if ($tab === 'personas')
        @if ($gestiona)
            <form method="POST" action="{{ route('marketing.espacios.personas', $espacio) }}" data-live="off">
                @csrf @method('PUT')
                <div class="es-fila" style="grid-template-columns:repeat(auto-fit, minmax(300px, 1fr))">
                    <div class="es-box">
                        <h4>Responsables <span class="es-muted">· asignan tareas y revisan entregas</span></h4>
                        @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'responsables', 'marcados' => $responsables->pluck('id')->all()])
                    </div>
                    <div class="es-box" style="margin-top:0">
                        <h4>Miembros <span class="es-muted">· reciben tareas y entregan</span></h4>
                        @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'miembros', 'marcados' => $miembros->pluck('id')->all()])
                    </div>
                </div>
                <div class="es-acciones" style="margin-top:12px"><button class="btn">Guardar personas</button></div>
                <p class="es-muted" style="text-align:right">Quien quede como responsable y miembro a la vez se queda como responsable. A quien se quita no se le borran sus entregas.</p>
            </form>
        @else
            <div class="es-fila" style="grid-template-columns:repeat(auto-fit, minmax(300px, 1fr))">
                @foreach (['Responsables' => $responsables, 'Miembros' => $miembros] as $titulo => $lista)
                    <div class="es-box" style="margin-top:0">
                        <h4>{{ $titulo }} <span class="es-muted">· {{ $lista->count() }}</span></h4>
                        <div class="es-lista-gente">
                            @forelse ($lista as $usr)
                                <div class="es-persona">@include('structure.gestion_marketing.espacios._avatar', ['u' => $usr])<span>{{ $usr->name }}<small>{{ $usr->email }}</small></span></div>
                            @empty
                                <span class="es-muted">Nadie todavía.</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- ============================== ENTREGAS ============================== --}}
    @if ($tab === 'entregas' && $gestiona)
        @php $cols = $tareas->sortByDesc(fn ($p) => $p->vence_en ?? $p->created_at)->values(); @endphp
        @if ($cols->isEmpty() || $miembros->isEmpty())
            <div class="es-vacio-g"><b>Aún no hay entregas</b>Aquí verás a cada miembro contra cada tarea: quién entregó, quién va tarde y qué falta revisar.</div>
        @else
            <div class="es-scroll">
                <table class="es-tabla">
                    <thead>
                        <tr>
                            <th>Persona</th>
                            @foreach ($cols as $p)
                                <th title="{{ $p->titulo }}"><a href="{{ route('marketing.espacios.publicacion', [$espacio, $p]) }}" style="color:inherit">{{ \Illuminate\Support\Str::limit($p->titulo, 22) }}</a><br><span style="font-weight:400">{{ $p->vence_en?->translatedFormat('j M') ?? 'Sin fecha' }}</span></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($miembros as $usr)
                            <tr>
                                <td><span style="display:flex; gap:8px; align-items:center">@include('structure.gestion_marketing.espacios._avatar', ['u' => $usr]){{ $usr->name }}</span></td>
                                @foreach ($cols as $p)
                                    @php $t = $entregas->get($p->id, collect())->firstWhere('user_id', $usr->id); @endphp
                                    <td>
                                        @if ($t)
                                            <a href="{{ route('marketing.espacios.publicacion', [$espacio, $p, 'entrega' => $t->id]) }}">@include('structure.gestion_marketing.espacios._chip', ['t' => $t])</a>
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
            <p class="es-muted">«—» = no se le asignó esa tarea. Toca un estado para revisar la entrega.</p>
        @endif
    @endif

    @if ($gestiona)
        <dialog class="es-dlg" id="esEditar">
            <form method="POST" action="{{ route('marketing.espacios.update', $espacio) }}" data-live="off">
                @csrf @method('PUT')
                <h3>Editar espacio</h3>
                @include('structure.gestion_marketing.espacios._form_espacio', ['e' => $espacio])
                <div class="es-acciones" style="margin-top:16px">
                    <button type="button" class="btn btn--ghost" onclick="this.closest('dialog').close()">Cancelar</button>
                    <button type="submit" class="btn">Guardar</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
