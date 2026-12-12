{{-- Reparación: trabajos, refacciones usadas, evidencia antes/durante/después y espera de refacción. --}}
@php
    use App\Models\OrdenServicio as OSr;
    use App\Models\OrdenServicioEvidencia as OSE;
    $enReparacion = in_array($o->estado, [OSr::EN_REPARACION, OSr::ESPERA_REFACCION, OSr::AMPLIACION_PENDIENTE], true);
    $mostrarRep = $enReparacion || $o->trabajos->isNotEmpty() || in_array($o->estado, [OSr::APROBADA, OSr::EN_VALIDACION], true);
    $editaRep = $esIngeniero && $enReparacion;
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

    @if ($o->trabajos->isNotEmpty())
        <table class="st-tabla" style="margin-bottom:12px;">
            <thead><tr><th>Tipo</th><th>Descripción</th><th style="text-align:right;">Cant.</th><th>Quién</th><th></th></tr></thead>
            <tbody>
                @foreach ($o->trabajos as $t)
                    <tr>
                        <td><span class="badge {{ $t->tipo === 'refaccion' ? 'badge--info' : 'badge--plain' }}">{{ $t->tipo === 'refaccion' ? 'Refacción' : 'Trabajo' }}</span></td>
                        <td>{{ $t->descripcion }}</td>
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
        <form method="POST" action="{{ route('st.trabajos.store', $o) }}" class="st-privado rp-form">
            @csrf
            <div class="rp-tipo">
                <label class="rc-check"><input type="radio" name="tipo" value="trabajo" checked> Trabajo realizado</label>
                <label class="rc-check"><input type="radio" name="tipo" value="refaccion"> Refacción usada</label>
            </div>
            <div class="rp-fila">
                <input type="text" name="descripcion" maxlength="500" required placeholder="Ej. Se cambió la tarjeta de video y se calibró el balance de blancos" list="rpCatalogo" data-rp-desc data-no-mayus>
                <input type="number" name="cantidad" min="1" max="999" value="1" title="Cantidad (solo refacciones)" data-rp-cant hidden>
                <input type="hidden" name="refaccion_id" data-rp-ref>
                <button type="submit" class="btn">Agregar</button>
            </div>
            <datalist id="rpCatalogo">@foreach ($refacciones as $r)<option value="{{ $r->name }}" data-id="{{ $r->id }}"></option>@endforeach</datalist>
        </form>
    @endif

    {{-- Evidencia de la reparación --}}
    @if ($esIngeniero && $enReparacion)
        <form method="POST" action="{{ route('st.evidencias.store', $o) }}" enctype="multipart/form-data" class="st-privado" style="margin-top:12px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            @csrf
            <input type="hidden" name="etapa" value="reparacion">
            <select name="momento" style="width:auto;">
                @foreach (OSE::MOMENTOS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
            </select>
            <input type="file" name="archivos[]" multiple accept="image/*,video/*,application/pdf" required style="flex:1; min-width:200px;">
            <label class="st-sub" style="display:flex; gap:6px; align-items:center; margin:0;"><input type="checkbox" name="publica" value="1" checked> Compartir con el cliente</label>
            <button type="submit" class="btn btn--ghost">Subir evidencia</button>
        </form>
    @endif
    @foreach (OSE::MOMENTOS as $k => $t)
        @php $grupo = $evRep->where('momento', $k); @endphp
        @if ($grupo->isNotEmpty())
            <span class="st-etq" style="display:block; margin-top:12px;">{{ $t }}</span>
            @include('structure.servicio_tecnico._galeria', ['lista' => $grupo, 'editable' => $esIngeniero || $user->can('st.asignar')])
        @endif
    @endforeach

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
    .rp-tipo { display:flex; gap:18px; flex-wrap:wrap; }
    .rp-tipo .rc-check { margin:0; }
    .rp-fila { display:flex; gap:8px; }
    .rp-fila [data-rp-desc] { flex:1; }
    .rp-fila [data-rp-cant] { width:90px; }
</style>

@push('scripts')
<script>
(function () {
    var form = document.querySelector('.rp-form');
    if (!form) return;
    var cat = {};
    document.querySelectorAll('#rpCatalogo option').forEach(function (o) { cat[o.value] = o.dataset.id; });
    function tipo() {
        var ref = form.tipo.value === 'refaccion';
        form.querySelector('[data-rp-cant]').hidden = !ref;
        form.querySelector('[data-rp-desc]').placeholder = ref ? 'Refacción (del catálogo o escrita)' : 'Ej. Se cambió la tarjeta de video y se calibró el balance de blancos';
    }
    form.querySelectorAll('[name=tipo]').forEach(function (r) { r.addEventListener('change', tipo); });
    form.querySelector('[data-rp-desc]').addEventListener('input', function () {
        form.querySelector('[data-rp-ref]').value = form.tipo.value === 'refaccion' ? (cat[this.value] || '') : '';
    });
})();
</script>
@endpush
@endif
