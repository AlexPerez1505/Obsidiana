@extends('layouts.dashboard')
@section('title', ($pub->exists ? 'Editar ' : 'Nueva ').mb_strtolower(\App\Models\MkPublicacion::TIPOS[$pub->tipo] ?? 'publicación'))
@section('page-title', 'Espacios de trabajo')

{{--
    Crear o editar una tarea, pregunta o material de un espacio. Se puede
    asignar ya, programar para una fecha o guardar como borrador; también
    llega aquí «Reutilizar publicación» con los datos copiados.
--}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $tipo = $pub->tipo;
        $esTarea = $tipo === 'tarea';
        $esPregunta = $tipo === 'pregunta';
        $asignable = $esTarea || $esPregunta;
        $nombre = ['tarea' => 'tarea', 'pregunta' => 'pregunta', 'material' => 'material'][$tipo] ?? 'publicación';
        $miembros = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'miembro')->sortBy('name');
        $responsables = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'responsable')->sortBy('name');
        $asignar = old('asignar', $asignados === null ? 'todos' : 'elegir');
        $marcados = old('asignados', $asignados ?? []);
        $plataformas = ['Facebook', 'Instagram', 'TikTok', 'WhatsApp', 'LinkedIn', 'Marketplace', 'YouTube', 'Sitio web', 'Impreso'];
        $categorias = ['Flyer', 'Carrusel', 'Reel / video corto', 'Video', 'Fotografía', 'Copy', 'Catálogo de WhatsApp', 'Ficha técnica', 'Congreso / expo', 'Campaña', 'Presentación'];
        $platSel = old('plataformas', $pub->plataformas ?? []);
        $publicada = $pub->exists && $pub->publicada();
        $opciones = old('opciones', $pub->opciones ?: ['', '']);
        $volver = $pub->exists ? route('marketing.espacios.publicacion', [$espacio, $pub]) : route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo']);
        $verProgramar = old('accion', $pub->estado === 'programada' ? 'programar' : '') === 'programar';
    @endphp

    <x-ui.page-header :title="($pub->exists ? 'Editar ' : ($origen ? 'Reutilizar como ' : 'Nueva ')).$nombre.' · '.$espacio->nombre" :back="$volver" />

    <form method="POST" enctype="multipart/form-data" class="es-form" data-live="off"
          action="{{ $pub->exists ? route('marketing.espacios.actualizar', [$espacio, $pub]) : route('marketing.espacios.publicar', $espacio) }}">
        @csrf
        @if ($pub->exists) @method('PUT') @else <input type="hidden" name="tipo" value="{{ $tipo }}"> @endif
        @if ($origen)<input type="hidden" name="copiar_de" value="{{ $origen->id }}">@endif

        @if ($origen)
            <div class="es-proxima">
                <b>Copiado de «{{ $origen->titulo }}»</b><span class="es-muted">{{ $origen->espacio->nombre }} · revisa los datos, la fecha y a quién se asigna.</span>
            </div>
        @endif

        <x-ui.card>
            <div class="es-campo">
                <label class="es-l" for="pTitulo">{{ $esPregunta ? 'Pregunta' : 'Título' }}</label>
                <input type="text" id="pTitulo" name="titulo" value="{{ old('titulo', $pub->titulo) }}" required maxlength="255"
                       placeholder="{{ $esPregunta ? 'Ej. ¿Qué día les queda la sesión de fotos del equipo nuevo?' : ($esTarea ? 'Ej. Flyer promoción torre de laparoscopía' : 'Ej. Guía de colores y logotipos 2027') }}">
            </div>
            <div class="es-campo">
                <label class="es-l" for="pInstr">{{ $tipo === 'material' ? 'Descripción' : 'Instrucciones' }} (opcional)</label>
                <textarea id="pInstr" name="instrucciones" rows="5" placeholder="{{ $esTarea ? 'Qué se necesita, medidas, texto, referencias, a quién va dirigido…' : '' }}">{{ old('instrucciones', $pub->instrucciones) }}</textarea>
            </div>

            @if ($esPregunta)
                @php $pt = old('pregunta_tipo', $pub->pregunta_tipo ?? 'corta'); @endphp
                <div class="es-campo">
                    <span class="es-l">Se responde con</span>
                    <div class="es-checks" style="margin-bottom:8px">
                        <label><input type="radio" name="pregunta_tipo" value="corta" @checked($pt === 'corta') data-es-pt> Respuesta escrita</label>
                        <label><input type="radio" name="pregunta_tipo" value="opciones" @checked($pt === 'opciones') data-es-pt> Opciones</label>
                    </div>
                    <div id="pOpciones" @if ($pt !== 'opciones') hidden @endif>
                        <div id="pOpcLista" style="display:flex; flex-direction:column; gap:6px">
                            @foreach ($opciones as $i => $o)
                                <input type="text" name="opciones[]" value="{{ $o }}" maxlength="255" placeholder="Opción {{ $i + 1 }}">
                            @endforeach
                        </div>
                        <button type="button" class="btn btn--ghost" style="margin-top:6px" onclick="var l=document.getElementById('pOpcLista'); var i=document.createElement('input'); i.type='text'; i.name='opciones[]'; i.maxLength=255; i.placeholder='Opción '+(l.children.length+1); l.appendChild(i); i.focus();">+ Opción</button>
                    </div>
                    <div class="es-checks" style="margin-top:10px"><label><input type="checkbox" name="ver_respuestas" value="1" @checked(old('ver_respuestas', $pub->ver_respuestas))> Al responder, cada quien puede ver las respuestas de los demás</label></div>
                </div>
            @endif

            <div class="es-fila">
                <div class="es-campo">
                    <label class="es-l" for="pMod">Módulo</label>
                    <select id="pMod" name="modulo_id">
                        <option value="">Sin módulo</option>
                        @foreach ($modulos as $m)<option value="{{ $m->id }}" @selected((string) old('modulo_id', $pub->modulo_id) === (string) $m->id)>{{ $m->nombre }}</option>@endforeach
                    </select>
                </div>
                @if ($asignable)
                    <div class="es-campo">
                        <label class="es-l" for="pFecha">Fecha de entrega</label>
                        <input type="date" id="pFecha" name="vence_fecha" value="{{ old('vence_fecha', $pub->vence_en?->toDateString()) }}">
                    </div>
                    <div class="es-campo">
                        <label class="es-l" for="pHora">Hora</label>
                        <input type="time" id="pHora" name="vence_hora" value="{{ old('vence_hora', $pub->vence_en?->format('H:i') ?? '18:00') }}">
                    </div>
                    <div class="es-campo">
                        <label class="es-l" for="pPuntos">Puntos</label>
                        <input type="number" id="pPuntos" name="puntos" min="1" max="1000" value="{{ old('puntos', $pub->puntos) }}" placeholder="Sin calificación">
                    </div>
                @endif
            </div>

            @if ($asignable)
                <div class="es-fila">
                    @if ($esTarea)
                        <div class="es-campo">
                            <label class="es-l" for="pCat">Tipo de pieza</label>
                            <input type="text" id="pCat" name="categoria" list="pCats" value="{{ old('categoria', $pub->categoria) }}" maxlength="120" placeholder="Flyer, Reel, Video…">
                            <datalist id="pCats">@foreach ($categorias as $c)<option value="{{ $c }}">@endforeach</datalist>
                        </div>
                        <div class="es-campo">
                            <label class="es-l" for="pPrio">Prioridad</label>
                            <select id="pPrio" name="prioridad">
                                @foreach (['baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta'] as $k => $t)<option value="{{ $k }}" @selected(old('prioridad', $pub->prioridad) === $k)>{{ $t }}</option>@endforeach
                            </select>
                        </div>
                    @endif
                    <div class="es-campo">
                        <label class="es-l" for="pRev">Quién revisa</label>
                        <select id="pRev" name="revisor_id">
                            @foreach ($responsables as $r)<option value="{{ $r->id }}" @selected((string) old('revisor_id', $pub->revisor_id ?? auth()->id()) === (string) $r->id)>{{ $r->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                @if ($esTarea)
                    <div class="es-campo">
                        <span class="es-l">Dónde se publica</span>
                        <div class="es-checks">
                            @foreach ($plataformas as $pl)<label><input type="checkbox" name="plataformas[]" value="{{ $pl }}" @checked(in_array($pl, $platSel))>{{ $pl }}</label>@endforeach
                        </div>
                    </div>
                @endif

                <div class="es-campo">
                    <span class="es-l">Asignar a</span>
                    @if ($miembros->isEmpty())
                        <p class="es-muted">Este espacio no tiene miembros. <a href="{{ route('marketing.espacios.show', [$espacio, 'tab' => 'personas']) }}">Agrégalos en Personas</a>; mientras, puedes asignarla a un responsable.</p>
                    @endif
                    <div class="es-checks" style="margin-bottom:8px">
                        <label><input type="radio" name="asignar" value="todos" @checked($asignar === 'todos' && $miembros->isNotEmpty()) @disabled($miembros->isEmpty()) data-es-asig> Todos los miembros ({{ $miembros->count() }})</label>
                        <label><input type="radio" name="asignar" value="elegir" @checked($asignar === 'elegir' || $miembros->isEmpty()) data-es-asig> Elegir personas</label>
                    </div>
                    <div class="es-pick" id="pElegir" @if ($asignar === 'todos' && $miembros->isNotEmpty()) hidden @endif>
                        @foreach ($miembros->merge($responsables) as $usr)
                            <label><input type="checkbox" name="asignados[]" value="{{ $usr->id }}" @checked(in_array($usr->id, $marcados))>
                                @include('structure.gestion_marketing.espacios._avatar', ['u' => $usr]) {{ $usr->name }}
                                @if ($usr->pivot->rol === 'responsable')<span class="es-muted">· responsable</span>@endif
                            </label>
                        @endforeach
                    </div>
                    @if ($publicada)<p class="es-muted">A quien quites se le borra solo si no ha entregado ni respondido nada.</p>@endif
                </div>
            @endif
        </x-ui.card>

        <x-ui.card style="margin-top:14px">
            <span class="es-l">Archivos y enlaces</span>
            @if ($origen && $origen->adjuntos)
                <div class="es-checks" style="flex-direction:column; margin-bottom:10px">
                    @foreach ($origen->adjuntos as $i => $a)
                        <label><input type="checkbox" name="copiar_adjuntos[]" value="{{ $i }}" checked> Copiar «{{ $a['nombre'] ?? ($a['url'] ?? 'archivo') }}»</label>
                    @endforeach
                </div>
            @endif
            @if ($pub->adjuntos)
                <div class="es-checks" style="flex-direction:column; margin-bottom:10px">
                    @foreach ($pub->adjuntos as $i => $a)
                        <label><input type="checkbox" name="quitar_adjuntos[]" value="{{ $i }}"> Quitar «{{ $a['nombre'] ?? ($a['url'] ?? 'archivo') }}»</label>
                    @endforeach
                </div>
            @endif
            <div class="es-campo">
                <input type="file" name="archivos[]" multiple>
                <p class="es-muted" style="margin:4px 0 0">Imágenes, PDF, videos, ZIP, PSD/AI… hasta 50 MB cada uno.</p>
            </div>
            <div id="pEnlaces" style="display:flex; flex-direction:column; gap:6px">
                <input type="url" name="enlaces[]" placeholder="Enlace de referencia (Canva, Drive, YouTube…)">
            </div>
            <button type="button" class="btn btn--ghost" style="margin-top:6px" onclick="var i=document.createElement('input'); i.type='url'; i.name='enlaces[]'; i.placeholder='Otro enlace'; document.getElementById('pEnlaces').appendChild(i); i.focus();">+ Otro enlace</button>
        </x-ui.card>

        @if (! $publicada)
            <div id="pProgramar" style="margin-top:14px" @if (! $verProgramar) hidden @endif>
                <x-ui.card>
                    <span class="es-l">Programar</span>
                    <p class="es-muted" style="margin:0 0 8px">Se publica sola en esa fecha y hora{{ $asignable ? '; en ese momento se asigna y se avisa' : '' }}.</p>
                    <div class="es-fila" style="max-width:420px">
                        <input type="date" name="publicar_fecha" value="{{ old('publicar_fecha', $pub->publicar_en?->toDateString() ?? now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}">
                        <input type="time" name="publicar_hora" value="{{ old('publicar_hora', $pub->publicar_en?->format('H:i') ?? '08:00') }}">
                    </div>
                    <div class="es-acciones" style="margin-top:10px; justify-content:flex-start">
                        <button type="submit" name="accion" value="programar" class="btn">Programar</button>
                    </div>
                </x-ui.card>
            </div>
        @endif

        <div class="es-acciones" style="margin-top:16px">
            <a class="btn btn--ghost" href="{{ $volver }}">Cancelar</a>
            @if ($publicada)
                <button type="submit" name="accion" value="publicar" class="btn">Guardar cambios</button>
            @else
                <button type="submit" name="accion" value="borrador" class="btn btn--ghost">Guardar borrador</button>
                <button type="button" class="btn btn--ghost" onclick="var c=document.getElementById('pProgramar'); c.hidden=false; c.scrollIntoView({behavior:'smooth', block:'center'});">Programar…</button>
                <button type="submit" name="accion" value="publicar" class="btn">{{ $asignable ? ($esPregunta ? 'Preguntar' : 'Asignar') : 'Publicar' }}</button>
            @endif
        </div>
    </form>

    @push('scripts')
    <script>
    document.addEventListener('change', function (e) {
        if (e.target.matches('[data-es-asig]')) document.getElementById('pElegir').hidden = e.target.value === 'todos';
        if (e.target.matches('[data-es-pt]')) document.getElementById('pOpciones').hidden = e.target.value !== 'opciones';
    });
    </script>
    @endpush
@endsection
