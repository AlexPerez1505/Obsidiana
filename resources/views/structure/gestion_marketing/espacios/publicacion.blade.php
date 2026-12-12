@extends('layouts.dashboard')
@section('title', $publicacion->titulo ?: 'Aviso')
@section('page-title', 'Espacios de trabajo')

{{--
    Una tarea o un material. A quien la recibe: «Tu trabajo» (archivos,
    enlace, entregar, comentarios privados). A los responsables: el estado
    de cada persona y, al abrir una, su entrega para aprobar o devolver.
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $esTarea = $publicacion->esTarea();
        $esPregunta = $publicacion->esPregunta();
        $asignable = $publicacion->asignable();
        $conteo = $entregas->groupBy(fn ($t) => $t->estadoEntrega())->map->count();
        $iconoPath = match ($publicacion->tipo) {
            'tarea' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'pregunta' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
            default => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        };
    @endphp

    <x-ui.page-header :title="$espacio->nombre" :back="route('marketing.espacios.show', [$espacio, 'tab' => $publicacion->tipo === 'aviso' ? 'tablon' : 'trabajo'])">
        @if ($gestiona && $publicacion->tipo !== 'aviso')
            <a class="btn btn--ghost" href="{{ route('marketing.espacios.editar', [$espacio, $publicacion]) }}">Editar</a>
            <form method="POST" action="{{ route('marketing.espacios.borrar', [$espacio, $publicacion]) }}" style="margin:0"
                  data-confirm="¿Eliminar «{{ $publicacion->titulo }}»?{{ $asignable ? ' También se borran las entregas, respuestas y archivos de todas las personas.' : '' }} No se puede deshacer.">
                @csrf @method('DELETE')<button class="btn btn--ghost" style="color:var(--danger)">Eliminar</button>
            </form>
        @endif
    </x-ui.page-header>

    @if ($gestiona && ! $publicacion->publicada())
        <div class="es-proxima" style="background:#fffbeb; border-color:#fde68a">
            <b>{{ $publicacion->estado === 'borrador' ? 'Borrador' : 'Programada para el '.$publicacion->publicar_en->translatedFormat('l j \d\e F, H:i') }}</b>
            <span class="es-muted" style="flex:1">Solo la ven los responsables. {{ $asignable ? 'Al publicarse se asigna y se avisa a las personas.' : '' }}</span>
            <form method="POST" action="{{ route('marketing.espacios.publicarAhora', [$espacio, $publicacion]) }}" style="margin:0" data-confirm="¿Publicar ahora?">@csrf<button class="btn">Publicar ahora</button></form>
        </div>
    @endif

    <div class="es-dos es-dos--der">
        {{-- ======================= Instrucciones ======================= --}}
        <section>
            <div style="display:flex; gap:14px; align-items:flex-start">
                <span class="es-ico es-av--lg" style="width:44px; height:44px; background: {{ $asignable ? $espacio->color : '#64748b' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $iconoPath !!}</svg></span>
                <div style="flex:1; min-width:0">
                    <h2 style="margin:0; font-size:26px; font-weight:700; color: {{ $espacio->color }}">{{ $publicacion->titulo }}</h2>
                    <div class="es-muted" style="margin-top:4px">
                        <x-ui.usuario :u="$publicacion->autor" vacio="Alguien" /> · {{ $publicacion->created_at->translatedFormat('j M Y, H:i') }}
                        @if ($publicacion->modulo) · {{ $publicacion->modulo->nombre }}@endif
                    </div>
                    @if ($asignable)
                        <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-top:8px; font-size:13px; font-weight:600">
                            <span>
                                {{ $publicacion->puntos ? $publicacion->puntos.' puntos' : 'Sin calificación' }}
                                @if ($esTarea)
                                    @if ($publicacion->categoria) · {{ $publicacion->categoria }}@endif
                                    @if ($publicacion->plataformas) · {{ implode(', ', $publicacion->plataformas) }}@endif
                                    · Prioridad {{ $publicacion->prioridad }}
                                @endif
                                @if ($publicacion->revisor) · Revisa <x-ui.usuario :u="$publicacion->revisor" />@endif
                            </span>
                            <span style="{{ $publicacion->vencida() ? 'color:var(--danger)' : '' }}">{{ $publicacion->vence_en ? 'Entrega: '.$publicacion->vence_en->translatedFormat('l j \d\e F, H:i') : 'Sin fecha de entrega' }}</span>
                        </div>
                    @endif
                    <div style="border-bottom:2px solid {{ $espacio->color }}; margin:14px 0"></div>
                    @if ($publicacion->instrucciones)<div class="es-post-txt" style="padding:0 0 12px">{{ $publicacion->instrucciones }}</div>@endif
                    @include('structure.gestion_marketing.espacios._adjuntos', ['lista' => $publicacion->adjuntos])

                    @if ($esPregunta && $respuestas->isNotEmpty())
                        <h4 style="margin:22px 0 8px; font-size:14px">{{ $gestiona ? 'Respuestas' : 'Respuestas de tus compañeros' }} <span class="es-muted">· {{ $respuestas->count() }}</span></h4>
                        @if ($publicacion->pregunta_tipo === 'opciones')
                            @php $porOpc = $respuestas->groupBy('respuesta')->map->count(); @endphp
                            <div class="es-box" style="margin-bottom:10px">
                                @foreach ($publicacion->opciones ?? [] as $o)
                                    @php $n = $porOpc->get($o, 0); $pct = $respuestas->count() ? round($n / $respuestas->count() * 100) : 0; @endphp
                                    <div style="margin-bottom:8px; font-size:13px"><div style="display:flex; justify-content:space-between"><span>{{ $o }}</span><b>{{ $n }} · {{ $pct }}%</b></div><div class="es-res-barra"><i style="width: {{ $pct }}%"></i></div></div>
                                @endforeach
                            </div>
                        @endif
                        <div class="es-box">
                            @foreach ($respuestas as $r)
                                <div class="es-com" style="padding:6px 0; border-bottom:1px solid var(--border)">
                                    @include('structure.gestion_marketing.espacios._avatar', ['u' => $r->user])
                                    <div style="flex:1"><b>{{ $r->user?->name }}</b><small>{{ $r->entregado_at?->translatedFormat('j M, H:i') }}@if ($r->entregadaTarde()) · <span class="es-tarde">con retraso</span>@endif</small><p>{{ $r->respuesta }}</p></div>
                                    @if ($gestiona)
                                        @if ($nota = $r->calificacionTexto())<span class="es-nota">{{ $nota }}</span>@endif
                                        <a href="{{ route('marketing.espacios.publicacion', [$espacio, $publicacion, 'entrega' => $r->id]) }}#entrega" class="es-muted" style="font-size:12px; margin-left:8px">{{ $publicacion->puntos ? 'Calificar' : 'Abrir' }}</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <h4 style="margin:22px 0 4px; font-size:14px">Comentarios del espacio</h4>
                    <div class="es-post" style="margin-top:6px">@include('structure.gestion_marketing.espacios._comentarios', ['p' => $publicacion])</div>
                </div>
            </div>
        </section>

        {{-- ======================= Lado derecho ======================= --}}
        <aside>
            {{-- Responsables: estado de cada persona. --}}
            @if ($gestiona && $asignable && $publicacion->publicada())
                <div class="es-box">
                    <h4>{{ $esPregunta ? 'Respuestas' : 'Entregas' }}</h4>
                    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:6px; text-align:center; margin-bottom:10px">
                        <div><b style="font-size:22px">{{ ($conteo['entregada'] ?? 0) + ($conteo['aprobada'] ?? 0) + ($conteo['respondida'] ?? 0) }}</b><div class="es-muted">{{ $esPregunta ? 'Respondieron' : 'Entregadas' }}</div></div>
                        <div><b style="font-size:22px">{{ ($conteo['asignada'] ?? 0) + ($conteo['en_curso'] ?? 0) + ($conteo['devuelta'] ?? 0) }}</b><div class="es-muted">Pendientes</div></div>
                        @if ($publicacion->puntos || ! $esPregunta)
                            <div><b style="font-size:22px">{{ $publicacion->puntos ? $entregas->whereNotNull('calificacion')->count() : ($conteo['aprobada'] ?? 0) }}</b><div class="es-muted">{{ $publicacion->puntos ? 'Calificadas' : 'Aprobadas' }}</div></div>
                        @endif
                    </div>
                    <div class="es-lista-gente">
                        @forelse ($entregas as $t)
                            <a class="es-persona" href="{{ route('marketing.espacios.publicacion', [$espacio, $publicacion, 'entrega' => $t->id]) }}#entrega"
                               style="text-decoration:none; color:inherit; {{ $abierta?->id === $t->id ? 'background:var(--primary-soft); border-radius:8px;' : '' }}">
                                @include('structure.gestion_marketing.espacios._avatar', ['u' => $t->user])
                                <span style="flex:1">{{ $t->user?->name }}@if ($t->entregado_at)<small>{{ $esPregunta ? 'Respondió' : 'Entregó' }} {{ $t->entregado_at->translatedFormat('j M, H:i') }}</small>@endif</span>
                                @if ($nota = $t->calificacionTexto())<span class="es-nota">{{ $nota }}</span>@else @include('structure.gestion_marketing.espacios._chip', ['t' => $t])@endif
                            </a>
                        @empty
                            <span class="es-muted">No está asignada a nadie. Edítala para asignarla.</span>
                        @endforelse
                    </div>
                </div>

                {{-- La entrega abierta: revisar. --}}
                @if ($abierta)
                    <div class="es-box" id="entrega">
                        <h4 style="display:flex; justify-content:space-between; gap:8px"><x-ui.usuario :u="$abierta->user" /> @include('structure.gestion_marketing.espacios._chip', ['t' => $abierta])</h4>
                        @if ($abierta->entregadaTarde())<p class="es-tarde" style="margin:0 0 6px">Entregado con retraso ({{ $abierta->entregado_at->translatedFormat('j M, H:i') }})</p>@endif
                        @if ($esPregunta)
                            @if (filled($abierta->respuesta))
                                <div style="background:var(--surface-2); border-radius:10px; padding:10px 12px; white-space:pre-line; font-size:14px">{{ $abierta->respuesta }}</div>
                            @else
                                <p class="es-muted">Todavía no responde.</p>
                            @endif
                        @elseif (empty($abierta->entrega_archivos) && blank($abierta->delivery_link))
                            <p class="es-muted">Todavía no ha subido nada.</p>
                        @endif
                        @include('structure.gestion_marketing.espacios._adjuntos', ['lista' => $abierta->entrega_archivos])
                        @if ($abierta->delivery_link)
                            @include('structure.gestion_marketing.espacios._adjuntos', ['lista' => [['tipo' => 'enlace', 'url' => $abierta->delivery_link, 'nombre' => parse_url($abierta->delivery_link, PHP_URL_HOST) ?: 'Enlace']]])
                        @endif

                        @if ($abierta->status === 'revision')
                            <form method="POST" action="{{ route('marketing.espacios.entregas.aprobar', $abierta) }}" style="margin:12px 0 8px" data-live="off">@csrf
                                @if ($publicacion->puntos)
                                    <label style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-size:13px">Calificación
                                        <input type="number" name="calificacion" min="0" max="{{ $publicacion->puntos }}" step="0.5" value="{{ $abierta->calificacion }}" style="width:90px"> / {{ $publicacion->puntos }}</label>
                                @endif
                                <button class="btn" style="width:100%">{{ $publicacion->puntos ? 'Aprobar y calificar' : 'Aprobar' }}</button>
                            </form>
                            <form method="POST" action="{{ route('marketing.espacios.entregas.devolver', $abierta) }}" data-live="off">@csrf
                                <textarea name="comentario" rows="3" placeholder="Qué hay que corregir…" required style="width:100%"></textarea>
                                <button class="btn btn--ghost" style="width:100%; margin-top:6px">Devolver con correcciones</button>
                            </form>
                        @elseif ($abierta->status === 'completada')
                            <p class="es-muted" style="margin-top:10px">{{ $esPregunta ? 'Respondida.' : 'Aprobada. Ya está en Biblioteca & catálogo si trae imagen o enlace.' }}</p>
                            @if ($publicacion->puntos)
                                <form method="POST" action="{{ route('marketing.espacios.entregas.calificar', $abierta) }}" data-live="off" style="display:flex; gap:8px; align-items:center; margin-top:6px; font-size:13px">@csrf
                                    Calificación <input type="number" name="calificacion" min="0" max="{{ $publicacion->puntos }}" step="0.5" value="{{ $abierta->calificacion }}" style="width:90px"> / {{ $publicacion->puntos }}
                                    <button class="btn btn--ghost">Guardar</button>
                                </form>
                            @endif
                        @elseif ($abierta->rejection_comment)
                            <p class="es-muted" style="margin-top:10px">Devuelta. Esperando que corrija y vuelva a entregar.</p>
                        @endif

                        @include('structure.gestion_marketing.espacios._privados', ['t' => $abierta])
                    </div>
                @endif
            @endif

            {{-- Quien recibió la tarea: su trabajo. --}}
            @if ($mia && $esPregunta)
                <div class="es-box">
                    <h4 style="display:flex; justify-content:space-between; gap:8px; align-items:center">Tu respuesta @include('structure.gestion_marketing.espacios._chip', ['t' => $mia])</h4>
                    @if ($nota = $mia->calificacionTexto())<p class="es-nota" style="font-size:22px; margin:0 0 8px">{{ $nota }}</p>@endif
                    @if (filled($mia->respuesta) && $mia->calificacion !== null)
                        <div style="background:var(--surface-2); border-radius:10px; padding:10px 12px; white-space:pre-line">{{ $mia->respuesta }}</div>
                    @else
                        <form method="POST" action="{{ route('marketing.espacios.entregas.responder', $mia) }}" data-live="off">@csrf
                            @if ($publicacion->pregunta_tipo === 'opciones')
                                <div class="es-opc">
                                    @foreach ($publicacion->opciones ?? [] as $o)
                                        <label><input type="radio" name="respuesta" value="{{ $o }}" @checked($mia->respuesta === $o) required> {{ $o }}</label>
                                    @endforeach
                                </div>
                            @else
                                <textarea name="respuesta" rows="4" required maxlength="5000" placeholder="Tu respuesta" style="width:100%">{{ old('respuesta', $mia->respuesta) }}</textarea>
                            @endif
                            @error('respuesta')<p style="color:var(--danger); font-size:13px; margin:6px 0 0">{{ $message }}</p>@enderror
                            <button class="btn" style="width:100%; margin-top:10px">{{ filled($mia->respuesta) ? 'Cambiar respuesta' : 'Enviar' }}</button>
                        </form>
                        @if (filled($mia->respuesta))<p class="es-muted" style="margin:6px 0 0">Puedes cambiarla mientras no esté calificada.</p>@endif
                    @endif
                    @include('structure.gestion_marketing.espacios._privados', ['t' => $mia])
                </div>
            @elseif ($mia)
                @php $estado = $mia->estadoEntrega(); $cerrada = in_array($estado, ['entregada', 'aprobada'], true); @endphp
                <div class="es-box">
                    <h4 style="display:flex; justify-content:space-between; gap:8px; align-items:center">Tu trabajo @include('structure.gestion_marketing.espacios._chip', ['t' => $mia])</h4>

                    @if ($nota = $mia->calificacionTexto())<p class="es-nota" style="font-size:22px; margin:0 0 8px">{{ $nota }}</p>@endif
                    @if ($mia->entregadaTarde() && $cerrada)<p class="es-tarde" style="margin:0 0 8px">Entregado con retraso</p>@endif
                    @if ($estado === 'devuelta' && $mia->rejection_comment)
                        <div style="background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:10px; padding:10px 12px; font-size:13px; white-space:pre-line; margin-bottom:10px"><b>Correcciones:</b> {{ $mia->rejection_comment }}</div>
                    @endif

                    @include('structure.gestion_marketing.espacios._adjuntos', [
                        'lista' => $mia->entrega_archivos,
                        'quitar' => $cerrada ? null : fn ($i) => route('marketing.espacios.entregas.quitar', [$mia, $i]),
                    ])
                    @if ($mia->delivery_link)
                        @include('structure.gestion_marketing.espacios._adjuntos', ['lista' => [['tipo' => 'enlace', 'url' => $mia->delivery_link, 'nombre' => parse_url($mia->delivery_link, PHP_URL_HOST) ?: 'Enlace']]])
                    @endif

                    @if (! $cerrada)
                        <form method="POST" action="{{ route('marketing.espacios.entregas.adjuntar', $mia) }}" enctype="multipart/form-data" data-live="off" style="display:flex; flex-direction:column; gap:6px; margin-top:8px">
                            @csrf
                            <input type="file" name="archivos[]" multiple style="font-size:12px">
                            <input type="url" name="enlace" value="{{ $mia->delivery_link }}" placeholder="Enlace de Canva, Drive, YouTube…">
                            <button class="btn btn--ghost">Agregar a mi trabajo</button>
                        </form>
                        <form method="POST" action="{{ route('marketing.espacios.entregas.entregar', $mia) }}" style="margin-top:8px">@csrf
                            <button class="btn" style="width:100%" @disabled(empty($mia->entrega_archivos) && blank($mia->delivery_link))>{{ $estado === 'devuelta' ? 'Volver a entregar' : 'Entregar' }}</button>
                        </form>
                        @if (empty($mia->entrega_archivos) && blank($mia->delivery_link))
                            <p class="es-muted" style="margin:6px 0 0">Agrega un archivo o un enlace para poder entregar.</p>
                        @endif
                    @elseif ($estado === 'entregada')
                        <form method="POST" action="{{ route('marketing.espacios.entregas.anular', $mia) }}" style="margin-top:10px" data-confirm="¿Anular la entrega? Podrás cambiar archivos y volver a entregar.">@csrf
                            <button class="btn btn--ghost" style="width:100%">Anular entrega</button>
                        </form>
                    @endif

                    @include('structure.gestion_marketing.espacios._privados', ['t' => $mia])
                </div>
            @elseif (! $gestiona && $asignable)
                <div class="es-box"><span class="es-muted">{{ $esPregunta ? 'Esta pregunta' : 'Esta tarea' }} no te la asignaron a ti.</span></div>
            @endif
        </aside>
    </div>
@endsection
