{{-- Reparación: trabajos, refacciones usadas, evidencia antes/durante/después y espera de refacción. --}}
@php
    use App\Models\OrdenServicio as OSr;
    use App\Models\OrdenServicioEvidencia as OSE;
    $enReparacion = in_array($o->estado, [OSr::EN_REPARACION, OSr::ESPERA_REFACCION, OSr::AMPLIACION_PENDIENTE], true);
    $mostrarRep = $enReparacion || $o->trabajos->isNotEmpty() || in_array($o->estado, [OSr::APROBADA, OSr::EN_VALIDACION], true);
    $editaRep = $esIngeniero && $enReparacion;
    // Ya no se está reparando: lo hecho queda plegado.
    $repHecha = ! $enReparacion && $o->estado !== OSr::APROBADA;
    $ultimaVal = $o->validaciones->first();
    $evRep = $o->evidencias->where('etapa', 'reparacion');
@endphp

@if ($mostrarRep)
<x-ui.card style="margin-top:18px;" id="reparacion">
    <div class="st-sec-cab">
        <h3>Reparación</h3>
        @if ($o->reparacion_iniciada_en)<span class="st-sub">Desde {{ $o->reparacion_iniciada_en->format('d/m/Y H:i') }}</span>@endif
    </div>

    @if ($o->estado === OSr::APROBADA)
        <p class="st-sub" style="margin:0;">El cliente aprobó el presupuesto. {{ $esIngeniero ? 'Inicia la reparación con el botón de arriba.' : 'Falta que '.($o->ingeniero?->name ?? 'el ingeniero').' la inicie.' }}</p>
    @endif

    @if ($o->regresadaDeValidacion() && $ultimaVal)
        <x-ui.alert type="danger" style="margin:0 0 12px;">
            <b>Regresó de validación</b> (<x-ui.usuario :u="$ultimaVal->validador" />, {{ $ultimaVal->created_at?->format('d/m/Y H:i') }}).
            {{ $ultimaVal->observaciones }}
            @foreach ($ultimaVal->pruebas->where('resultado', 'falla') as $pf)
                <br>· {{ $pf->prueba }}{{ $pf->observacion ? ': '.$pf->observacion : '' }}
            @endforeach
        </x-ui.alert>
    @endif

    @if ($o->estado === OSr::ESPERA_REFACCION)
        <div class="st-siguiente" style="border-left-color:var(--accent); margin:0 0 12px;">
            <b>En espera de refacción{{ $o->espera_fecha_estimada ? ' · estimada '.$o->espera_fecha_estimada->format('d/m/Y') : '' }}</b>
            {{ $o->espera_motivo }}<br><span class="st-sub">Al cliente: {{ $o->siguiente_paso }}</span>
            @if ($esIngeniero)
                <form method="POST" action="{{ route('st.reanudar', $o) }}" style="margin-top:8px;">@csrf<button class="btn" type="submit">Llegó: reanudar reparación</button></form>
            @endif
        </div>
    @endif

    @if ($o->estado === OSr::AMPLIACION_PENDIENTE)
        <div class="st-siguiente" style="border-left-color:var(--accent); margin:0 0 12px;">
            <b>Trabajo adicional esperando al cliente</b>
            Puedes seguir con lo ya autorizado; lo adicional se hace cuando lo apruebe.
        </div>
    @endif

    @if ($repHecha)<details class="st-plegado"><summary>Ver trabajos y evidencia</summary>@endif
    @if ($o->trabajos->isNotEmpty())
        <table class="st-tabla" style="margin-bottom:12px;">
            <thead><tr><th>Tipo</th><th>Descripción</th><th style="text-align:right;">Cant.</th><th>Quién</th><th></th></tr></thead>
            <tbody>
                @foreach ($o->trabajos as $t)
                    <tr>
                        <td><span class="badge {{ $t->tipo === 'refaccion' ? 'badge--info' : 'badge--plain' }}">{{ $t->tipo === 'refaccion' ? 'Refacción' : 'Trabajo' }}</span></td>
                        <td>
                            {{ $t->descripcion }}
                            @if ($t->tipo === 'refaccion' && $t->origen)
                                @if ($t->origen === 'comprar' && $t->llego_en)
                                    <span class="rt-origen rt-origen--llego">Comprada · llegó {{ $t->llego_en->format('d/m') }}</span>
                                @else
                                    <span class="rt-origen rt-origen--{{ $t->origen }}">{{ \App\Services\Almacen\TomaDeRefacciones::ORIGENES[$t->origen] }}</span>
                                @endif
                                @if ($t->origen === 'comprar' && ! $t->llego_en)
                                    <form method="POST" action="{{ route('gestion.servicios.refacciones.llego', ['tipo' => 'st', 'id' => $t->id]) }}" style="display:inline;">@csrf
                                        <button type="submit" class="st-link" style="border:0;background:none;padding:0;font:inherit;font-size:12px;font-weight:700;color:var(--primary);cursor:pointer;">Ya llegó</button></form>
                                @endif
                            @endif
                        </td>
                        <td style="text-align:right;">{{ $t->cantidad ? rtrim(rtrim(number_format((float) $t->cantidad, 2), '0'), '.') : '' }}</td>
                        <td class="st-sub"><x-ui.usuario :u="$t->autor" /> · {{ $t->created_at?->format('d/m H:i') }}</td>
                        <td>
                            @if ($editaRep)
                                <form method="POST" action="{{ route('st.trabajos.quitar', [$o, $t]) }}" data-confirm="Se quita «{{ $t->descripcion }}» del registro." data-confirm-title="Quitar" data-confirm-ok="Quitar" data-confirm-danger>@csrf
                                    <button type="submit" class="st-quitar" aria-label="Quitar">×</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($editaRep)
        <span class="st-etq" style="display:block; margin:4px 0 6px;">Trabajo realizado</span>
        <form method="POST" action="{{ route('st.trabajos.store', $o) }}" class="st-privado rp-form">
            @csrf
            <input type="hidden" name="tipo" value="trabajo">
            <div class="rp-fila">
                <input type="text" name="descripcion" maxlength="500" required placeholder="Ej. Se cambió la tarjeta de video y se calibró el balance de blancos" data-rp-desc data-no-mayus>
                <button type="submit" class="btn">Agregar</button>
            </div>
        </form>

        <span class="st-etq" style="display:block; margin:16px 0 6px;">Refacciones</span>
        <div class="st-privado">
            @include('partials.refacciones-tomar', ['accion' => route('st.trabajos.store', $o), 'catalogo' => $refacciones, 'ocultos' => ['tipo' => 'refaccion'], 'ancla' => 'rtSt'])
        </div>
    @endif

    {{-- Evidencia de la reparación --}}
    @if ($esIngeniero && $enReparacion)
        @include('structure.servicio_tecnico._subir_evidencia', ['etapa' => 'reparacion', 'momentos' => OSE::MOMENTOS, 'publica' => true])
    @endif
    @foreach (OSE::MOMENTOS as $k => $t)
        @php $grupo = $evRep->where('momento', $k); @endphp
        @if ($grupo->isNotEmpty())
            <span class="st-etq" style="display:block; margin-top:12px;">{{ $t }}</span>
            @include('structure.servicio_tecnico._galeria', ['lista' => $grupo, 'editable' => $editaRep || $user->can('st.asignar')])
        @endif
    @endforeach
    @if ($repHecha)</details>@endif

    @if ($esIngeniero && $o->estado === OSr::EN_REPARACION)
        <div class="st-acciones" style="margin:16px 0 0;">
            <button type="button" class="btn btn--ghost" data-abrir="dlgEspera">En espera de refacción</button>
            <form method="POST" action="{{ route('st.validacion.solicitar', $o) }}" data-confirm="Se manda a validación técnica. Otra persona hará las pruebas de salida; si algo falla, regresa contigo."
                  data-confirm-title="Mandar a validación" data-confirm-ok="Mandar">@csrf
                <button type="submit" class="btn" @disabled($faltaValidar)>Mandar a validación</button>
            </form>
        </div>
        @if ($faltaValidar)
            <p class="st-sub" style="text-align:right; margin:6px 0 0;">Para mandar a validación falta: {{ implode(', ', $faltaValidar) }}.</p>
        @endif

        <dialog class="st-dialog" id="dlgEspera">
            <form method="POST" action="{{ route('st.espera', $o) }}">
                @csrf
                <h3>En espera de refacción</h3>
                <textarea data-no-mayus name="motivo" rows="2" maxlength="500" required placeholder="Interno: qué refacción falta, con quién se pidió…"></textarea>
                <div><span class="st-etq">Fecha estimada de llegada (si se sabe)</span><input type="date" name="fecha_estimada" min="{{ today()->format('Y-m-d') }}"></div>
                <textarea data-no-mayus name="mensaje_cliente" rows="2" maxlength="500" placeholder="Mensaje para el cliente (si lo dejas vacío se arma uno con la fecha)."></textarea>
                <p class="st-sub" style="margin:0;">Se le avisa al cliente del cambio de plazo.</p>
                <div class="st-dialog-acc">
                    <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                    <button type="submit" class="btn">Poner en espera</button>
                </div>
            </form>
        </dialog>
    @endif
</x-ui.card>

<style>
    .rp-form { display:grid; gap:10px; }
    .rp-fila { display:flex; gap:8px; }
    .rp-fila [data-rp-desc] { flex:1; }
</style>

@endif
