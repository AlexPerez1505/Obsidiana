{{-- Campos del espacio (crear/editar). En crear también se eligen responsables y miembros. --}}
@php
    $color = old('color', $e?->color ?? \App\Models\MkEspacio::COLORES[0]);
@endphp
<div class="es-form">
    <div class="es-campo">
        <label class="es-l" for="esNombre{{ $e?->id }}">Nombre</label>
        <input type="text" id="esNombre{{ $e?->id }}" name="nombre" value="{{ old('nombre', $e?->nombre) }}" required maxlength="120" placeholder="Ej. Redes sociales, Diseño, Congreso FEMECOG 2027">
    </div>
    <div class="es-campo">
        <label class="es-l" for="esDesc{{ $e?->id }}">Descripción (opcional)</label>
        <input type="text" id="esDesc{{ $e?->id }}" name="descripcion" value="{{ old('descripcion', $e?->descripcion) }}" maxlength="500" placeholder="Para qué es este espacio">
    </div>
    <div class="es-campo">
        <span class="es-l">Color</span>
        <div class="es-colores">
            @foreach (\App\Models\MkEspacio::COLORES as $c)
                <label style="background: {{ $c }}"><input type="radio" name="color" value="{{ $c }}" @checked($color === $c)><i></i></label>
            @endforeach
        </div>
    </div>
    @if (! $e)
        <div class="es-fila">
            <div>
                <span class="es-l">Responsables <span class="es-muted">(asignan y revisan; tú ya estás)</span></span>
                @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'responsables', 'marcados' => []])
            </div>
            <div>
                <span class="es-l">Miembros <span class="es-muted">(reciben tareas)</span></span>
                @include('structure.gestion_marketing.espacios._pick', ['nombre' => 'miembros', 'marcados' => []])
            </div>
        </div>
    @endif
</div>
