{{-- Validación técnica: pruebas de salida con criterios por tipo de equipo, firma y su historial. --}}
@php
    use App\Models\OrdenServicio as OSv;
    $enValidacion = $o->estado === OSv::EN_VALIDACION;
    $mostrarVal = $enValidacion || $o->validaciones->isNotEmpty() || $o->estado === OSv::RECHAZADA || ($o->estado === OSv::LISTA_DEVOLUCION && $o->sin_reparar);
    $tieneFirma = $user->tieneFirma();
@endphp

@if ($mostrarVal)
<x-ui.card style="margin-top:18px;" id="validacion">
    <div class="st-sec-cab">
        <h3>{{ $o->sin_reparar || $o->estado === OSv::RECHAZADA ? 'Devolución' : 'Validación técnica' }}</h3>
        @if ($o->validada_en)<span class="badge badge--ok">Validada {{ $o->validada_en->format('d/m/Y H:i') }} · <x-ui.usuario :u="$o->validador" /></span>@endif
    </div>

    {{-- Presupuesto rechazado: devolver sin reparar --}}
    @if ($o->estado === OSv::RECHAZADA)
        <p class="st-sub" style="margin:0 0 10px;">El cliente rechazó el presupuesto. Prepara la devolución sin reparar (o haz una versión nueva si lo pidió).
            @if ($o->acepta_cargo_diagnostico) Cargo de diagnóstico aceptado al recibir: <b>${{ number_format((float) $o->cargo_diagnostico, 2) }}</b> (se cobra en la devolución). @else Sin cargos acordados al recibir. @endif
        </p>
        @can('st.asignar')
            <button type="button" class="btn" data-abrir="dlgSinReparar">Preparar devolución sin reparar</button>
            <dialog class="st-dialog" id="dlgSinReparar">
                <form method="POST" action="{{ route('st.sin_reparar', $o) }}">
                    @csrf
                    <h3>Devolver sin reparar</h3>
                    <textarea data-no-mayus name="motivo" rows="2" maxlength="1000" required placeholder="Motivo (lo ve el cliente). Ej. El cliente no autorizó la reparación."></textarea>
                    <textarea data-no-mayus name="condicion" rows="3" maxlength="2000" required placeholder="Condición en que se devuelve. Ej. Igual que al recibirlo: rayón en la tapa, sin piezas faltantes; se armó como llegó."></textarea>
                    <p class="st-sub" style="margin:0;">Al recibirlo: {{ $o->condicion_fisica }}</p>
                    <div class="st-dialog-acc">
                        <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                        <button type="submit" class="btn">Lista para devolución</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endif

    @if ($o->estado === OSv::LISTA_DEVOLUCION && $o->sin_reparar)
        <div class="rgrid-2">
            <div><span class="st-etq">Motivo</span><p class="st-texto">{{ $o->motivo_sin_reparar }}</p></div>
            <div><span class="st-etq">Condición de devolución</span><p class="st-texto">{{ $o->condicion_devolucion }}</p></div>
        </div>
    @endif

    {{-- Formulario de validación --}}
    @if ($enValidacion)
        @if ($puedeValidar)
            @php $filasVal = old('pruebas', $criterios->map(fn ($c) => ['prueba' => $c->criterio, 'resultado' => '', 'observacion' => ''])->all()) ?: [['prueba' => '', 'resultado' => '', 'observacion' => '']]; @endphp
            <form method="POST" action="{{ route('st.validacion.store', $o) }}" id="vlForm">
                @csrf
                <span class="st-etq">Pruebas de salida {{ $criterios->isNotEmpty() ? '(criterios del taller para '.($o->equipo?->tipo ?? 'este equipo').')' : '' }}</span>
                @if ($criterios->isEmpty())
                    <p class="st-sub" style="margin:0 0 8px;">No hay criterios para este tipo de equipo. Escribe las pruebas que hiciste @can('st.validar')o <a href="{{ route('st.criterios.index') }}" target="_blank" rel="noopener">da de alta los criterios</a>@endcan.</p>
                @endif
                <div class="st-filas-edit" id="vlPruebas">
                    @foreach ($filasVal as $i => $p)
                        <div class="st-fila-edit">
                            <input type="text" name="pruebas[{{ $i }}][prueba]" value="{{ $p['prueba'] }}" maxlength="200" placeholder="Prueba" data-no-mayus>
                            <select name="pruebas[{{ $i }}][resultado]" required>
                                <option value="">Resultado…</option>
                                @foreach ($resultados as $k => $t)<option value="{{ $k }}" @selected(($p['resultado'] ?? '') === $k)>{{ $t }}</option>@endforeach
                            </select>
                            <input type="text" name="pruebas[{{ $i }}][observacion]" value="{{ $p['observacion'] ?? '' }}" maxlength="500" placeholder="Medición u observación" data-no-mayus>
                            <button type="button" class="st-quitar" data-quitar-fila aria-label="Quitar">×</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn--ghost" data-agregar="vlPruebas" style="margin-top:8px; font-size:12.5px;">+ Prueba</button>

                <div class="rgrid-2" style="margin-top:12px;">
                    <div><span class="st-etq">Observaciones (si algo falla, explícale al ingeniero)</span>
                        <textarea data-no-mayus name="observaciones" rows="3" maxlength="3000">{{ old('observaciones') }}</textarea></div>
                    <div><span class="st-etq">Garantía del servicio (días)</span>
                        <input type="number" name="garantia_dias" min="0" max="1095" value="{{ old('garantia_dias', \App\Services\ServicioTecnico\Reparaciones::GARANTIA_DIAS) }}"></div>
                </div>

                <span class="st-etq" style="margin-top:12px; display:block;">Firma de quien valida</span>
                @if ($tieneFirma)
                    <label class="rc-check" style="margin:0 0 8px;"><input type="checkbox" name="usar_firma_registrada" value="1" id="vlRegistrada" checked> Usar mi firma registrada</label>
                    <img src="{{ $user->firmaUrl() }}" alt="Tu firma registrada" class="vl-firma" id="vlFirmaReg">
                @endif
                <div id="vlPad" @if ($tieneFirma) hidden @endif>
                    <canvas class="vl-pad" height="150"></canvas>
                    <input type="hidden" name="firma" id="vlFirma">
                    <a href="#" class="st-sub" id="vlLimpiar">Limpiar</a>
                </div>

                <div class="st-acciones" style="margin:16px 0 0;">
                    <button type="submit" class="btn">Registrar validación</button>
                </div>
                <p class="st-sub" style="text-align:right; margin:6px 0 0;">Si alguna prueba falla, la orden regresa al ingeniero. Si todas pasan, queda lista para devolución.</p>
            </form>
        @elseif ((int) $o->ingeniero_id === (int) $user->id)
            <p class="st-sub" style="margin:0;">Esperando a que otra persona haga las pruebas de salida: quien reparó no puede validar su propio trabajo.</p>
        @else
            <p class="st-sub" style="margin:0;">Esperando la validación técnica.</p>
        @endif
    @endif

    {{-- Historial --}}
    @foreach ($o->validaciones as $v)
        <div class="ps" style="margin-top:12px;">
            <div class="ps-cab">
                <div><b>{{ $v->aprobada() ? 'Pasó' : 'No pasó' }}</b>
                    <span class="badge {{ $v->aprobada() ? 'badge--ok' : 'badge--danger' }}" style="margin-left:6px;">{{ $v->aprobada() ? 'Aprobada' : 'Regresó al ingeniero' }}</span>
                    <span class="st-sub"><x-ui.usuario :u="$v->validador" /> · {{ $v->created_at?->format('d/m/Y H:i') }}</span></div>
                @if ($v->firma_path)<img src="{{ route('st.validaciones.firma', [$o, $v]) }}" alt="Firma" style="max-height:48px;">@endif
            </div>
            <table class="st-tabla" style="margin-top:8px;">
                <tbody>
                    @foreach ($v->pruebas as $pr)
                        <tr><td>{{ $pr->prueba }}</td>
                            <td><span class="badge {{ $pr->resultado === 'ok' ? 'badge--ok' : ($pr->resultado === 'falla' ? 'badge--danger' : 'badge--plain') }}">{{ $resultados[$pr->resultado] ?? $pr->resultado }}</span></td>
                            <td>{{ $pr->observacion ?: '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($v->observaciones)<p class="st-texto" style="margin-top:8px;">{{ $v->observaciones }}</p>@endif
        </div>
    @endforeach
</x-ui.card>

<style>
    .vl-pad { display:block; width:100%; max-width:520px; border:1px dashed var(--border); border-radius:10px; background:#fff; touch-action:none; }
    .vl-firma[hidden], #vlPad[hidden] { display:none !important; }
    .vl-firma { display:block; max-height:90px; border:1px solid var(--border); border-radius:10px; background:#fff; margin-bottom:8px; }
</style>

@push('scripts')
<script>
(function () {
    var form = document.getElementById('vlForm');
    if (!form) return;
    var reg = document.getElementById('vlRegistrada'), pad = document.getElementById('vlPad');
    reg && reg.addEventListener('change', function () {
        pad.hidden = reg.checked; document.getElementById('vlFirmaReg').hidden = !reg.checked; if (!reg.checked) ajustar();
    });

    var lienzo = form.querySelector('.vl-pad'), ctx = lienzo.getContext('2d'), firmando = false, trazos = 0;
    function ajustar() { var w = lienzo.clientWidth; if (w && lienzo.width !== w) { lienzo.width = w; ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.strokeStyle = '#111'; } }
    function punto(e) { var r = lienzo.getBoundingClientRect(), t = e.touches ? e.touches[0] : e; return { x: t.clientX - r.left, y: t.clientY - r.top }; }
    function inicio(e) { e.preventDefault(); ajustar(); firmando = true; var p = punto(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }
    function mover(e) { if (!firmando) return; e.preventDefault(); var p = punto(e); ctx.lineTo(p.x, p.y); ctx.stroke(); trazos++; }
    function fin() { firmando = false; }
    ['mousedown', 'touchstart'].forEach(function (ev) { lienzo.addEventListener(ev, inicio, { passive: false }); });
    ['mousemove', 'touchmove'].forEach(function (ev) { lienzo.addEventListener(ev, mover, { passive: false }); });
    ['mouseup', 'mouseleave', 'touchend'].forEach(function (ev) { lienzo.addEventListener(ev, fin); });
    document.getElementById('vlLimpiar').addEventListener('click', function (e) { e.preventDefault(); ctx.clearRect(0, 0, lienzo.width, lienzo.height); trazos = 0; });
    if (!pad.hidden) ajustar();

    form.addEventListener('submit', function (e) {
        var usaReg = reg && reg.checked;
        if (!usaReg) {
            if (trazos < 5) { e.preventDefault(); showToast('Firma la validación antes de registrarla.', 'warn'); return; }
            document.getElementById('vlFirma').value = lienzo.toDataURL('image/png');
        }
        if (form.dataset.ok === '1') return;
        e.preventDefault();
        var falla = Array.prototype.some.call(form.querySelectorAll('select[name$="[resultado]"]'), function (s) { return s.value === 'falla'; });
        confirmModal({
            title: falla ? 'Regresar al ingeniero' : 'Aprobar validación',
            message: falla ? 'Hay pruebas que fallaron: la orden regresa al ingeniero con tus observaciones.' : 'Todas las pruebas pasan: el equipo queda listo para devolución y se genera el reporte de servicio.',
            confirmText: falla ? 'Regresar' : 'Aprobar', danger: falla
        }).then(function (ok) { if (ok) { form.dataset.ok = '1'; form.requestSubmit(); } });
    });
})();
</script>
@endpush
@endif
