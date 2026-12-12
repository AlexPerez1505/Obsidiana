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
    <div class="es-campo">
        <span class="es-l">Ilustración de la portada</span>
        @php $tema = old('tema', $e?->tema ?? 'general'); @endphp
        <div class="es-temas">
            @foreach (\App\Models\MkEspacio::TEMAS as $k => $txt)
                <label style="background: {{ $e?->color ?? $color }}" data-es-tema>
                    <input type="radio" name="tema" value="{{ $k }}" @checked($tema === $k)>{{ $txt }}
                    @include('structure.gestion_marketing.espacios._ilustracion', ['tema' => $k])<i></i>
                </label>
            @endforeach
        </div>
    </div>
    @if ($e)
        <div class="es-campo">
            <span class="es-l">Foto de portada (opcional, en lugar de la ilustración)</span>
            <input type="file" name="portada" accept="image/*">
            @if ($e->portada)<label class="es-checks" style="margin-top:6px"><span><input type="checkbox" name="quitar_portada" value="1"> Quitar la foto actual</span></label>@endif
        </div>
        <div class="es-campo">
            <span class="es-l">Código para unirse</span>
            <input type="hidden" name="codigo_activo_enviado" value="1">
            <div class="es-checks">
                <label><input type="checkbox" name="codigo_activo" value="1" @checked($e->codigo_activo)> Permitir que se unan con el código <b>{{ $e->codigo }}</b></label>
                <label><input type="checkbox" name="nuevo_codigo" value="1"> Cambiar el código</label>
            </div>
        </div>
    @endif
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
@once
@push('scripts')
<script>
// Las muestras de ilustración toman el color elegido.
document.addEventListener('change', function (e) {
    if (!e.target.matches('.es-colores input[name=color]')) return;
    e.target.closest('form').querySelectorAll('[data-es-tema]').forEach(function (l) { l.style.background = e.target.value; });
});
</script>
@endpush
@endonce
