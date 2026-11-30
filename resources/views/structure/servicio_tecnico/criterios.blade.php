@extends('layouts.dashboard')
@section('title', 'Criterios de aceptación')
@section('page-title', 'Criterios de aceptación')

@section('content')
    @include('structure.servicio_tecnico._estilos')

    <x-ui.page-header title="Criterios de aceptación" :back="route('st.validacion.cola')" />

    <div class="rgrid-sidebar">
        <div>
            @forelse ($criterios as $grupo => $lista)
                <x-ui.card style="padding:0; {{ $loop->first ? '' : 'margin-top:18px;' }}">
                    <div style="padding:16px 18px 6px;"><x-ui.section-title style="margin:0;">{{ $grupo }}</x-ui.section-title></div>
                    <table class="st-tabla">
                        <tbody>
                            @foreach ($lista as $c)
                                <tr>
                                    <td style="{{ $c->activo ? '' : 'color:var(--muted); text-decoration:line-through;' }}">{{ $c->criterio }}</td>
                                    <td style="width:130px; text-align:right;">
                                        <form method="POST" action="{{ route('st.criterios.activo', $c) }}">@csrf
                                            <button type="submit" class="btn btn--ghost" style="font-size:12px; padding:5px 10px;">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-ui.card>
            @empty
                <x-ui.card><p class="st-sub" style="margin:0;">Aún no hay criterios. Agrega las pruebas de salida que el taller exige para cada tipo de equipo.</p></x-ui.card>
            @endforelse
        </div>

        <div>
            <x-ui.card>
                <x-ui.section-title style="margin:0 0 10px;">Agregar criterio</x-ui.section-title>
                <form method="POST" action="{{ route('st.criterios.store') }}" style="display:grid; gap:10px;">
                    @csrf
                    <select name="equipment_type_id">
                        <option value="">Todos los equipos</option>
                        @foreach ($tipos as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    </select>
                    <input type="text" name="criterio" maxlength="200" required placeholder="Ej. Imagen estable 30 min sin parpadeo" data-no-mayus>
                    <button type="submit" class="btn">Agregar</button>
                </form>
                <p class="st-sub" style="margin:12px 0 0;">En cada validación se piden los criterios generales más los del tipo de equipo. Desactivar uno no cambia las validaciones ya hechas.</p>
            </x-ui.card>
        </div>
    </div>
@endsection
