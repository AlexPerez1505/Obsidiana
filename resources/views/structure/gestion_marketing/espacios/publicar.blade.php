@extends('layouts.dashboard')
@section('title', ($pub->exists ? 'Editar ' : 'Nueva ').($pub->tipo === 'tarea' ? 'tarea' : 'material'))
@section('page-title', 'Espacios de trabajo')

{{-- Crear o editar una tarea o un material de un espacio. --}}
@section('content')
    @include('structure.gestion_marketing.espacios._estilos')
    @php
        $esTarea = $pub->tipo === 'tarea';
        $miembros = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'miembro')->sortBy('name');
        $responsables = $espacio->personas->filter(fn ($p) => $p->pivot->rol === 'responsable')->sortBy('name');
        $asignar = old('asignar', $asignados === null || $miembros->pluck('id')->diff($asignados)->isEmpty() ? 'todos' : 'elegir');
        $marcados = old('asignados', $asignados ?? []);
        $plataformas = ['Facebook', 'Instagram', 'TikTok', 'WhatsApp', 'LinkedIn', 'Marketplace', 'YouTube', 'Sitio web', 'Impreso'];
        $categorias = ['Flyer', 'Carrusel', 'Reel / video corto', 'Video', 'Fotografía', 'Copy', 'Catálogo de WhatsApp', 'Ficha técnica', 'Congreso / expo', 'Campaña', 'Presentación'];
        $platSel = old('plataformas', $pub->plataformas ?? []);
    @endphp

    <x-ui.page-header :title="($pub->exists ? 'Editar ' : 'Nueva ').($esTarea ? 'tarea' : 'material').' · '.$espacio->nombre"
                      :back="$pub->exists ? route('marketing.espacios.publicacion', [$espacio, $pub]) : route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo'])" />

    <form method="POST" enctype="multipart/form-data" class="es-form" data-live="off"
          action="{{ $pub->exists ? route('marketing.espacios.actualizar', [$espacio, $pub]) : route('marketing.espacios.publicar', $espacio) }}">
        @csrf
        @if ($pub->exists) @method('PUT') @else <input type="hidden" name="tipo" value="{{ $pub->tipo }}"> @endif

        <x-ui.card>
            <div class="es-campo">
                <label class="es-l" for="pTitulo">Título</label>
                <input type="text" id="pTitulo" name="titulo" value="{{ old('titulo', $pub->titulo) }}" required maxlength="255"
                       placeholder="{{ $esTarea ? 'Ej. Flyer promoción torre de laparoscopía' : 'Ej. Guía de colores y logotipos 2027' }}">
            </div>
            <div class="es-campo">
                <label class="es-l" for="pInstr">{{ $esTarea ? 'Instrucciones' : 'Descripción' }} (opcional)</label>
                <textarea id="pInstr" name="instrucciones" rows="6" placeholder="{{ $esTarea ? 'Qué se necesita, medidas, texto, referencias, a quién va dirigido…' : '' }}">{{ old('instrucciones', $pub->instrucciones) }}</textarea>
            </div>

            <div class="es-fila">
                <div class="es-campo">
                    <label class="es-l" for="pMod">Módulo</label>
                    <select id="pMod" name="modulo_id">
                        <option value="">Sin módulo</option>
                        @foreach ($modulos as $m)<option value="{{ $m->id }}" @selected((string) old('modulo_id', $pub->modulo_id) === (string) $m->id)>{{ $m->nombre }}</option>@endforeach
                    </select>
                </div>
                @if ($esTarea)
                    <div class="es-campo">
                        <label class="es-l" for="pFecha">Fecha de entrega</label>
                        <input type="date" id="pFecha" name="vence_fecha" value="{{ old('vence_fecha', $pub->vence_en?->toDateString()) }}">
                    </div>
                    <div class="es-campo">
                        <label class="es-l" for="pHora">Hora</label>
                        <input type="time" id="pHora" name="vence_hora" value="{{ old('vence_hora', $pub->vence_en?->format('H:i') ?? '18:00') }}">
                    </div>
                @endif
            </div>

            @if ($esTarea)
                <div class="es-fila">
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
                    <div class="es-campo">
                        <label class="es-l" for="pRev">Quién revisa</label>
                        <select id="pRev" name="revisor_id">
                            @foreach ($responsables as $r)<option value="{{ $r->id }}" @selected((string) old('revisor_id', $pub->revisor_id ?? auth()->id()) === (string) $r->id)>{{ $r->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="es-campo">
                    <span class="es-l">Dónde se publica</span>
                    <div class="es-checks">
                        @foreach ($plataformas as $pl)<label><input type="checkbox" name="plataformas[]" value="{{ $pl }}" @checked(in_array($pl, $platSel))>{{ $pl }}</label>@endforeach
                    </div>
                </div>

                <div class="es-campo">
                    <span class="es-l">Asignar a</span>
                    @if ($miembros->isEmpty())
                        <p class="es-muted">Este espacio no tiene miembros. <a href="{{ route('marketing.espacios.show', [$espacio, 'tab' => 'personas']) }}">Agrégalos en Personas</a>; mientras, puedes asignarla a un responsable.</p>
                    @endif
                    <div class="es-checks" style="margin-bottom:8px">
                        <label><input type="radio" name="asignar" value="todos" @checked($asignar === 'todos') @disabled($miembros->isEmpty()) data-es-asig> Todos los miembros ({{ $miembros->count() }})</label>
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
                    @if ($pub->exists)<p class="es-muted">A quien quites se le borra la tarea solo si no ha entregado nada.</p>@endif
                </div>
            @endif
        </x-ui.card>

        <x-ui.card style="margin-top:14px">
            <span class="es-l">Archivos y enlaces</span>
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

        <div class="es-acciones" style="margin-top:16px">
            <a class="btn btn--ghost" href="{{ $pub->exists ? route('marketing.espacios.publicacion', [$espacio, $pub]) : route('marketing.espacios.show', [$espacio, 'tab' => 'trabajo']) }}">Cancelar</a>
            <button type="submit" class="btn">{{ $pub->exists ? 'Guardar cambios' : ($esTarea ? 'Asignar' : 'Publicar') }}</button>
        </div>
    </form>

    @push('scripts')
    <script>
    document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-es-asig]')) return;
        document.getElementById('pElegir').hidden = e.target.value === 'todos';
    });
    </script>
    @endpush
@endsection
