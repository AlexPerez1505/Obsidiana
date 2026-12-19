@include('partials.archivos-acumulados')
@php
    // Pagos del calendario con su saldo actual: la vista previa de "cómo se reparte" los usa
    $planPagos = $venta->pagos->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'saldo' => round($p->saldo(), 2)])->values();
    // Lo que ya subió el vendedor: si es lo mismo, se aprueba ese y no se captura otro.
    $porAprobar = \App\Models\CobroSolicitud::with('subidoPor:id,name')
        ->where('venta_id', $venta->id)->where('estado', \App\Models\CobroSolicitud::PENDIENTE)->latest('id')->get();
    $conPinCobro = filled(auth()->user()->approval_pin_hash);
@endphp
{{-- Modales de la pantalla de cobranza. --}}

{{-- ===================== Agregar IVA a mensualidades ===================== --}}
@if (isset($ivaCandidatas) && $ivaCandidatas->isNotEmpty())
    <dialog class="cb-modal" id="modalIva">
        <form method="POST" action="{{ route('commercial.ventas.cobros.iva.agregar', $venta) }}" class="cb-modal-box" data-iva-form>
            @csrf
            <div class="cb-modal-head">
                <h3>Agregar IVA a las mensualidades</h3>
                <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="cb-modal-body">
                <p class="cb-iva-intro">
                    Esta venta salió <b>sin IVA</b>. Se agrega el 16 % solo a lo que <b>falta por pagar</b> de cada mensualidad que marques;
                    lo ya cobrado no cambia y el total de la venta sube lo mismo.
                </p>
                <div class="cb-iva-lista">
                    @foreach ($ivaCandidatas as $x)
                        <label class="cb-iva-fila">
                            <input type="checkbox" name="pagos[]" value="{{ $x['pago']->id }}" data-iva="{{ $x['iva'] }}" data-monto="{{ (float) $x['pago']->monto }}" data-saldo="{{ $x['saldo'] }}" checked>
                            <span class="cb-iva-nom">
                                {{ $x['pago']->nombre }}
                                <small>{{ optional($x['pago']->fecha)->format('d/m/Y') ?: 'Sin fecha' }} · falta ${{ number_format($x['saldo'], 2) }}</small>
                            </span>
                            <span class="cb-iva-mas">+${{ number_format($x['iva'], 2) }}</span>
                            <span class="cb-iva-nuevo">${{ number_format($x['saldo'] + $x['iva'], 2) }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="cb-iva-total">
                    <span>IVA a agregar</span>
                    <b data-iva-total></b>
                </div>
                <p class="cb-nota" style="margin-top:6px;">Total de la venta: ${{ number_format($venta->montoExigible(), 2) }} → <b data-iva-nuevo-total></b></p>
            </div>
            <div class="cb-modal-foot">
                <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
                <button type="submit" class="erp-btn sm" data-iva-ok>Agregar IVA</button>
            </div>
        </form>
    </dialog>
    <script>
    (function () {
        const f = document.querySelector('[data-iva-form]');
        if (!f) return;
        const base = {{ round($venta->montoExigible(), 2) }};
        const din = n => '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        // Igual que el servidor: cada mensualidad lleva su propio IVA.
        function cerrados(marcadas) {
            return marcadas.map(c => parseFloat(c.dataset.iva));
        }
        function pintar() {
            const todas = [...f.querySelectorAll('[data-iva]')];
            const marcadas = todas.filter(c => c.checked);
            const ivas = cerrados(marcadas);
            todas.forEach(c => {
                const fila = c.closest('.cb-iva-fila');
                const i = marcadas.indexOf(c);
                const iva = i >= 0 ? ivas[i] : parseFloat(c.dataset.iva);
                fila.querySelector('.cb-iva-mas').textContent = '+' + din(iva);
                fila.querySelector('.cb-iva-nuevo').textContent = din(parseFloat(c.dataset.saldo) + iva);
            });
            const t = Math.round(ivas.reduce((s, v) => s + v, 0) * 100) / 100;
            f.querySelector('[data-iva-total]').textContent = '+' + din(t);
            f.querySelector('[data-iva-nuevo-total]').textContent = din(base + t);
            f.querySelector('[data-iva-ok]').disabled = marcadas.length === 0;
        }
        f.addEventListener('change', pintar);
        pintar();
    })();
    </script>
@endif

{{-- ===================== Registrar un pago ===================== --}}
<dialog class="cb-modal" id="modalCobro">
    <form method="POST" action="{{ route('commercial.ventas.cobros.store', $venta) }}"
          enctype="multipart/form-data" class="cb-modal-box">
        @csrf

        <div class="cb-modal-head">
            <h3>Registrar pago</h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            @if ($porAprobar->isNotEmpty())
                {{-- Para no hacer doble trabajo: si es uno de estos, se aprueba ese. --}}
                <div class="cb-dup" data-dup>
                    <div class="cb-dup-t">Ya subieron {{ $porAprobar->count() === 1 ? 'un pago' : $porAprobar->count().' pagos' }} de esta venta</div>
                    <p>Si es el mismo pago, toca «Es este» y apruébalo con tu {{ $conPinCobro ? 'NIP' : 'contraseña' }} aquí mismo; no lo registres otra vez.</p>
                    @foreach ($porAprobar as $s)
                        <div class="cb-dup-fila" data-dup-monto="{{ (float) $s->monto }}">
                            <span><b>${{ number_format((float) $s->monto, 2) }}</b> · {{ $s->metodoLabel() }} · {{ $s->fecha->format('d/m/Y') }} · <x-ui.usuario :u="$s->subidoPor" vacio="—" /></span>
                            <button type="button" class="erp-btn ghost sm" data-dup-aprobar="{{ $s->id }}">Es este</button>
                            <div class="cb-dup-nip" data-dup-nip="{{ $s->id }}" hidden>
                                <input type="password" name="nip" form="cbAprobar{{ $s->id }}" autocomplete="off"
                                       inputmode="{{ $conPinCobro ? 'numeric' : 'text' }}"
                                       placeholder="{{ $conPinCobro ? 'Tu NIP' : 'Tu contraseña' }}" aria-label="{{ $conPinCobro ? 'Tu NIP de aprobación' : 'Tu contraseña' }}">
                                <button type="submit" class="erp-btn sm" form="cbAprobar{{ $s->id }}">Aprobar</button>
                            </div>
                        </div>
                    @endforeach
                    <p class="cb-dup-aviso" data-dup-aviso hidden>Ese monto ya lo subieron por aprobar. Toca «Es este» para aprobarlo, o marca abajo que es un pago distinto.</p>
                    <label class="cb-dup-check">
                        <input type="checkbox" name="es_otro_pago" value="1" data-dup-otro @checked(old('es_otro_pago'))>
                        Es un pago distinto a {{ $porAprobar->count() === 1 ? 'ese' : 'esos' }}
                    </label>
                </div>
            @endif

            <label for="cbParcialidad">Aplicar a</label>
            <select id="cbParcialidad" name="venta_pago_id">
                <option value="">Automático: empieza por el primer pago pendiente</option>
                @foreach ($venta->pagos as $p)
                    <option value="{{ $p->id }}" @disabled($p->saldo() <= 0)>
                        {{ $p->nombre }} — saldo ${{ number_format($p->saldo(), 2) }}
                    </option>
                @endforeach
            </select>

            <div class="cb-2">
                <div>
                    <label for="cbFecha" class="cb-mt">Fecha del pago</label>
                    <input type="date" id="cbFecha" name="fecha" value="{{ old('fecha', now()->format('Y-m-d')) }}" required>
                </div>
                <div>
                    <label for="cbMonto" class="cb-mt">Monto</label>
                    <input type="number" id="cbMonto" name="monto" step="0.01" min="0.01" data-fp-monto
                           max="{{ $venta->saldo() }}" value="{{ old('monto') }}" required
                           data-plan='@json($planPagos)'>
                    <p class="cb-nota">Saldo disponible ${{ number_format($venta->saldo(), 2) }}</p>
                    <div class="cb-nota" data-reparto hidden style="color:var(--text); line-height:1.6;"></div>
                </div>
            </div>

            <div class="cb-2" data-fp-simple>
                <div>
                    <label for="cbMetodo" class="cb-mt">Método</label>
                    <select id="cbMetodo" name="metodo" required>
                        @foreach ($metodos as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(old('metodo') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cbRef" class="cb-mt">Referencia</label>
                    <input type="text" id="cbRef" name="referencia" value="{{ old('referencia') }}"
                           placeholder="Folio bancario, últimos 4 dígitos…">
                </div>
            </div>
            {{-- Pago dividido: ej. mitad en efectivo y mitad por transferencia. --}}
            @include('structure.commercial_management.cobros._formas_pago')

            <label for="cbNota" class="cb-mt">Nota</label>
            <input type="text" id="cbNota" name="nota" value="{{ old('nota') }}" placeholder="Opcional">

            <label for="cbEvidencias" class="cb-mt">Evidencia del pago <small>(obligatoria)</small></label>
            <label class="cb-drop" for="cbEvidencias" data-drop>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                <span data-nombre>Comprobante, captura o ficha de depósito</span>
                <small>Imagen o PDF · hasta 5 archivos</small>
            </label>
            <input type="file" id="cbEvidencias" name="evidencias[]" multiple required data-acumular data-max="5"
                   accept="image/*,.pdf" class="cb-file">
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm">Registrar pago</button>
        </div>
    </form>
    {{-- Aprobar lo que subió el vendedor sin salir de esta ventana. --}}
    @foreach ($porAprobar as $s)
        <form method="POST" action="{{ route('commercial.comprobantes.aprobar', $s) }}" id="cbAprobar{{ $s->id }}" hidden>@csrf</form>
    @endforeach
</dialog>

{{-- ===================== Recorrer fechas ===================== --}}
<dialog class="cb-modal" id="modalRecorrer">
    <form method="POST" action="{{ route('commercial.ventas.cobros.recorrer', $venta) }}" class="cb-modal-box">
        @csrf

        <div class="cb-modal-head">
            <h3>Recorrer fechas</h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            <p class="cb-explica">
                Se moverá el calendario para que el primer pago pendiente caiga en la fecha que elijas,
                conservando los días entre una parcialidad y la siguiente.
                <b>Las parcialidades que ya tienen pagos no se mueven.</b>
            </p>

            <label for="cbNueva" class="cb-mt">Nueva fecha del primer pago pendiente</label>
            <input type="date" id="cbNueva" name="nueva_fecha" value="{{ now()->format('Y-m-d') }}" required>
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm">Recorrer</button>
        </div>
    </form>
</dialog>

{{-- ===================== Agregar parcialidad ===================== --}}
<dialog class="cb-modal" id="modalParcialidad">
    <form method="POST" action="{{ route('commercial.ventas.cobros.parcialidad.agregar', $venta) }}" class="cb-modal-box">
        @csrf

        <div class="cb-modal-head">
            <h3>Agregar parcialidad</h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            <label for="cbPNombre">Nombre</label>
            <input type="text" id="cbPNombre" name="nombre" placeholder="Ej. Pago 4" required>

            <div class="cb-2">
                <div>
                    <label for="cbPFecha" class="cb-mt">Fecha</label>
                    <input type="date" id="cbPFecha" name="fecha" value="{{ now()->addMonth()->format('Y-m-d') }}" required>
                </div>
                <div>
                    <label for="cbPMonto" class="cb-mt">Monto</label>
                    <input type="number" id="cbPMonto" name="monto" step="0.01" min="0.01" required>
                </div>
            </div>
            <div class="cb-cuadre" data-cuadre hidden></div>
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm">Agregar</button>
        </div>
    </form>
</dialog>

{{-- ===================== Eliminar un pago del calendario ===================== --}}
@php
    // Pagos que todavía no reciben ningún cobro: entre ellos se puede repartir lo eliminado.
    $pagosSinCobro = $venta->pagos->reject(fn ($p) => $p->tieneCobros())
        ->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'monto' => round((float) $p->monto, 2)])->values();
@endphp
<dialog class="cb-modal" id="modalEliminarParcialidad">
    <form method="POST" class="cb-modal-box" data-form data-sin-cobro="{{ json_encode($pagosSinCobro) }}">
        @csrf @method('DELETE')

        <div class="cb-modal-head">
            <h3>Eliminar «<span data-nombre></span>»</h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            <p style="margin-top:0;">Este pago es de <b data-monto></b>. Al quitarlo, el calendario deja de cubrir esa cantidad y <b>los montos de los otros pagos se tienen que cambiar</b>. ¿Cómo quieres hacerlo?</p>

            <label class="cb-opcion" data-op-auto>
                <input type="radio" name="ajuste" value="auto" checked>
                <span>
                    <b>Automático</b>
                    <small>Se reparte entre los pagos que faltan por pagar (los que no tienen ningún cobro). Lo ya pagado no se toca.</small>
                    <span class="cb-reparto-lista" data-reparto-auto></span>
                </span>
            </label>
            <label class="cb-opcion">
                <input type="radio" name="ajuste" value="manual">
                <span>
                    <b>Lo ajusto yo a mano</b>
                    <small>Solo se elimina este pago; después cambias los montos con el lápiz de cada pago.</small>
                </span>
            </label>
            <p class="cb-nota" data-sin-pendientes hidden style="color:var(--danger, #c0392b);">No queda ningún otro pago sin cobros donde repartirlo: tendrás que agregar un pago o ajustarlo a mano.</p>
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm" style="background:var(--danger, #c0392b); border-color:var(--danger, #c0392b);">Eliminar pago</button>
        </div>
    </form>
</dialog>

{{-- ===================== Editar un pago recibido (primeras 24 h) ===================== --}}
<dialog class="cb-modal" id="modalEditarCobro">
    <form method="POST" enctype="multipart/form-data" class="cb-modal-box" data-form>
        @csrf @method('PUT')

        <div class="cb-modal-head">
            <h3>Editar pago <span data-folio></span></h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            <p class="cb-nota" style="margin-top:0;">Se puede editar hasta el <b data-hasta></b>. Conserva el mismo folio y queda en los movimientos qué cambió.</p>

            <div class="cb-2">
                <div>
                    <label for="cbXFecha">Fecha del pago</label>
                    <input type="date" id="cbXFecha" name="fecha" required>
                </div>
                <div>
                    <label for="cbXMonto">Monto</label>
                    <input type="number" id="cbXMonto" name="monto" step="0.01" min="0.01" required>
                    <p class="cb-nota" data-tope></p>
                </div>
            </div>

            <div class="cb-2">
                <div>
                    <label for="cbXMetodo" class="cb-mt">Método</label>
                    <select id="cbXMetodo" name="metodo" required>
                        <option value="dividido" data-op-dividido hidden>Dividido</option>
                        @foreach ($metodos as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <p class="cb-nota" data-dividido hidden></p>
                </div>
                <div>
                    <label for="cbXRef" class="cb-mt">Referencia</label>
                    <input type="text" id="cbXRef" name="referencia" maxlength="255" placeholder="Folio bancario, últimos 4 dígitos…">
                </div>
            </div>

            <label for="cbXNota" class="cb-mt">Nota</label>
            <input type="text" id="cbXNota" name="nota" maxlength="255" placeholder="Opcional">

            <div class="cb-mt" style="font-size:13px; font-weight:600;">Comprobante actual</div>
            <div class="cb-ev-lista" data-ev-lista></div>
            <p class="cb-nota" data-ev-aviso hidden style="color:var(--danger, #c0392b);">Debe quedar al menos un comprobante: agrega otro antes de quitar este.</p>

            <label for="cbXEvidencias" class="cb-mt">Agregar comprobante <small>(opcional)</small></label>
            <label class="cb-drop" for="cbXEvidencias" data-drop>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                <span data-nombre>Comprobante, captura o ficha de depósito</span>
                <small>Imagen o PDF · hasta 5 archivos</small>
            </label>
            <input type="file" id="cbXEvidencias" name="evidencias[]" multiple accept="image/*,.pdf" class="cb-file" data-acumular data-max="5">
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm">Guardar cambios</button>
        </div>
    </form>
</dialog>

{{-- ===================== Editar parcialidad ===================== --}}
<dialog class="cb-modal" id="modalEditarParcialidad">
    <form method="POST" class="cb-modal-box" data-form>
        @csrf @method('PUT')

        <div class="cb-modal-head">
            <h3>Editar <span data-titulo>parcialidad</span></h3>
            <button type="button" class="cb-x" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal-body">
            <div class="cb-2">
                <div>
                    <label for="cbEFecha">Fecha</label>
                    <input type="date" id="cbEFecha" name="fecha" required>
                </div>
                <div>
                    <label for="cbEMonto">Monto</label>
                    <input type="number" id="cbEMonto" name="monto" step="0.01" min="0" required>
                    <p class="cb-nota" data-piso hidden></p>
                </div>
            </div>
            <div class="cb-cuadre" data-cuadre hidden></div>
        </div>

        <div class="cb-modal-foot">
            <button type="button" class="erp-btn ghost sm" data-cerrar>Cancelar</button>
            <button type="submit" class="erp-btn sm">Guardar</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    function abrir(el) {
        if (typeof el.showModal === 'function') { el.showModal(); } else { el.setAttribute('open', ''); }
    }

    document.querySelectorAll('.cb-modal').forEach(function (m) {
        m.querySelectorAll('[data-cerrar]').forEach(function (b) {
            b.addEventListener('click', function () { m.close(); });
        });
        m.addEventListener('click', function (e) { if (e.target === m) m.close(); });
    });

    // Botones que abren un modal por id
    document.querySelectorAll('[data-abrir]').forEach(function (b) {
        b.addEventListener('click', function () {
            var m = document.getElementById(b.dataset.abrir);
            if (m) abrir(m);
        });
    });

    // Registrar pago: puede venir de una parcialidad concreta
    var mCobro = document.getElementById('modalCobro');

    // Pagos ya subidos por el vendedor: "Es este" cierra y abre su aprobación.
    document.querySelectorAll('[data-dup-aprobar]').forEach(function (b) {
        b.addEventListener('click', function () {
            var caja = mCobro.querySelector('[data-dup-nip="' + b.dataset.dupAprobar + '"]');
            b.hidden = true;
            caja.hidden = false;
            var nip = caja.querySelector('input');
            nip.required = true;
            nip.focus();
        });
    });

    // Antes de registrar: si el monto es igual a uno ya subido y no se marcó
    // que es otro pago, se detiene y se señala cuál es.
    var formCobro = mCobro ? mCobro.querySelector('form') : null;
    if (formCobro) {
        formCobro.addEventListener('submit', function (e) {
            var otro = formCobro.querySelector('[data-dup-otro]');
            if (!otro || otro.checked) return;
            var monto = parseFloat(document.getElementById('cbMonto').value || '0');
            var igual = Array.prototype.find.call(formCobro.querySelectorAll('[data-dup-monto]'), function (f) {
                return Math.abs(parseFloat(f.dataset.dupMonto) - monto) < 0.01;
            });
            if (!igual) return;
            e.preventDefault();
            formCobro.querySelectorAll('.cb-dup-fila').forEach(function (f) { f.classList.remove('is-igual'); });
            igual.classList.add('is-igual');
            formCobro.querySelector('[data-dup]').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            var aviso = formCobro.querySelector('[data-dup-aviso]');
            if (aviso) aviso.hidden = false;
        });
    }

    @if (request('registrar') && ! $venta->cancelada())
        // Viene de "Registrar pago" en la venta: abre directo la ventana.
        if (mCobro) { abrir(mCobro); }
    @endif

    @if (session('cb_duplicado'))
        // Regresó porque ya lo habían subido: se vuelve a abrir con lo capturado.
        if (mCobro) { abrir(mCobro); setTimeout(function () { if (typeof mostrarReparto === 'function') mostrarReparto(); }, 0); }
    @endif

    document.querySelectorAll('[data-cobrar]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (b.dataset.parcialidad) {
                document.getElementById('cbParcialidad').value = b.dataset.parcialidad;
            }
            if (b.dataset.monto) {
                document.getElementById('cbMonto').value = b.dataset.monto;
            }
            abrir(mCobro);
            mostrarReparto();
        });
    });

    // Eliminar un pago del calendario: preguntar cómo cubrir lo que deja.
    var mElimPar = document.getElementById('modalEliminarParcialidad');
    if (mElimPar) {
        var fElim = mElimPar.querySelector('[data-form]');
        var sinCobro = [];
        try { sinCobro = JSON.parse(fElim.dataset.sinCobro || '[]'); } catch (e) { sinCobro = []; }
        var dineroE = function (n) { return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

        document.querySelectorAll('[data-eliminar-parcialidad]').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = b.dataset, monto = parseFloat(d.monto) || 0;
                fElim.action = d.url;
                mElimPar.querySelector('[data-nombre]').textContent = d.nombre;
                mElimPar.querySelector('[data-monto]').textContent = dineroE(monto);

                // Vista previa del reparto: partes iguales en centavos, el último absorbe el redondeo.
                var otros = sinCobro.filter(function (p) { return String(p.id) !== String(d.id); });
                var auto = mElimPar.querySelector('input[value="auto"]');
                var caja = mElimPar.querySelector('[data-reparto-auto]');
                mElimPar.querySelector('[data-sin-pendientes]').hidden = otros.length > 0;
                mElimPar.querySelector('[data-op-auto]').classList.toggle('is-off', !otros.length);
                auto.disabled = !otros.length;
                (otros.length ? auto : mElimPar.querySelector('input[value="manual"]')).checked = true;

                if (otros.length) {
                    var cent = Math.round(monto * 100), cada = Math.floor(cent / otros.length);
                    caja.innerHTML = otros.map(function (p, i) {
                        var suma = (i === otros.length - 1 ? cent - cada * (otros.length - 1) : cada) / 100;
                        return '<span>' + esc(p.nombre) + ': ' + dineroE(p.monto) + ' → <b>' + dineroE(p.monto + suma) + '</b></span>';
                    }).join('');
                } else {
                    caja.textContent = '';
                }
                abrir(mElimPar);
            });
        });
    }

    // Editar un pago recibido (primeras 24 h): se llena la ventana con lo que tiene.
    var mEditCobro = document.getElementById('modalEditarCobro');
    if (mEditCobro) {
        var fEdit = mEditCobro.querySelector('[data-form]');
        var selMetodo = document.getElementById('cbXMetodo');
        var opDividido = selMetodo.querySelector('[data-op-dividido]');
        var notaDividido = mEditCobro.querySelector('[data-dividido]');
        var inMonto = document.getElementById('cbXMonto');
        var montoOriginal = 0;

        // Un pago dividido solo sigue dividido si no cambia el monto.
        function revisarDividido() {
            var esDiv = !opDividido.hidden;
            if (!esDiv) return;
            var cambio = Math.abs((parseFloat(inMonto.value) || 0) - montoOriginal) > 0.009;
            opDividido.disabled = cambio;
            if (cambio && selMetodo.value === 'dividido') selMetodo.value = 'transferencia';
            notaDividido.textContent = cambio
                ? 'Cambiaste el monto: elige una sola forma de pago.'
                : 'Era dividido: ' + notaDividido.dataset.texto;
        }
        inMonto.addEventListener('input', revisarDividido);

        document.querySelectorAll('[data-editar-cobro]').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = b.dataset;
                fEdit.action = d.url;
                mEditCobro.querySelector('[data-folio]').textContent = d.folio;
                mEditCobro.querySelector('[data-hasta]').textContent = d.hasta;
                document.getElementById('cbXFecha').value = d.fecha;
                inMonto.value = d.monto;
                inMonto.max = d.tope;
                montoOriginal = parseFloat(d.monto) || 0;
                mEditCobro.querySelector('[data-tope]').textContent = 'Máximo $' + (parseFloat(d.tope) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 });
                document.getElementById('cbXRef').value = d.referencia || '';
                document.getElementById('cbXNota').value = d.nota || '';
                window.limpiarArchivos(document.getElementById('cbXEvidencias'));
                mEditCobro.querySelector('[data-drop] [data-nombre]').textContent = 'Comprobante, captura o ficha de depósito';
                var evs = [];
                try { evs = JSON.parse(d.evidencias || '[]'); } catch (e) { evs = []; }
                pintarEvidencias(evs);

                var esDiv = d.metodo === 'dividido';
                opDividido.hidden = !esDiv;
                opDividido.disabled = false;
                notaDividido.hidden = !esDiv;
                notaDividido.dataset.texto = d.dividido || '';
                selMetodo.value = d.metodo;
                revisarDividido();
                abrir(mEditCobro);
            });
        });

        // Comprobantes que ya tiene: se ven y se pueden quitar, pero siempre
        // tiene que quedar al menos uno (uno de antes o uno nuevo).
        var listaEv = mEditCobro.querySelector('[data-ev-lista]');
        var avisoEv = mEditCobro.querySelector('[data-ev-aviso]');
        var inEvid = document.getElementById('cbXEvidencias');

        function quedan() {
            var viejos = listaEv.querySelectorAll('.cb-ev:not(.is-quitado)').length;
            return viejos + inEvid.files.length;
        }

        function pintarEvidencias(evs) {
            listaEv.textContent = '';
            avisoEv.hidden = true;
            if (!evs.length) {
                listaEv.innerHTML = '<p class="cb-nota" style="margin:0;">Este pago no tiene comprobante.</p>';
                return;
            }
            evs.forEach(function (ev) {
                var caja = document.createElement('div');
                caja.className = 'cb-ev';
                caja.innerHTML = '<a href="' + esc(ev.url) + '" target="_blank" rel="noopener" title="Abrir ' + esc(ev.nombre) + '">'
                    + (ev.imagen ? '<img src="' + esc(ev.url) + '" alt="" loading="lazy">' : '<div class="cb-ev-pdf">PDF</div>')
                    + '<div class="cb-ev-nom">' + esc(ev.nombre) + '</div></a>'
                    + '<button type="button" class="cb-ev-quitar">Quitar</button>'
                    + '<input type="hidden" name="quitar_evidencias[]" value="' + ev.id + '" disabled>';
                var btn = caja.querySelector('.cb-ev-quitar');
                var oculto = caja.querySelector('input');
                btn.addEventListener('click', function () {
                    var quitado = caja.classList.contains('is-quitado');
                    if (!quitado && quedan() <= 1) { avisoEv.hidden = false; return; }
                    caja.classList.toggle('is-quitado', !quitado);
                    oculto.disabled = quitado;
                    btn.textContent = quitado ? 'Quitar' : 'Deshacer';
                    avisoEv.hidden = true;
                });
                listaEv.appendChild(caja);
            });
        }

        inEvid.addEventListener('change', function () {
            var n = this.files.length;
            mEditCobro.querySelector('[data-drop] [data-nombre]').textContent = n === 1 ? this.files[0].name
                : (n ? n + ' archivos elegidos' : 'Comprobante, captura o ficha de depósito');
            // Si quitó comprobantes y luego vació los nuevos, se regresa uno para no quedar en cero.
            if (quedan() === 0) {
                var uno = listaEv.querySelector('.cb-ev.is-quitado .cb-ev-quitar');
                if (uno) uno.click();
            }
            avisoEv.hidden = true;
        });
    }

    // Vista previa de cómo se reparte el monto entre los pagos del calendario.
    // El cobro sigue siendo UN solo recibo; esto solo muestra a qué pagos cae.
    var cbMonto = document.getElementById('cbMonto');
    var cbParcialidad = document.getElementById('cbParcialidad');
    var cajaReparto = document.querySelector('[data-reparto]');
    var plan = [];
    try { plan = JSON.parse(cbMonto.getAttribute('data-plan') || '[]'); } catch (e) { plan = []; }

    function dinero(n) { return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    function mostrarReparto() {
        if (!cbMonto || !cajaReparto) return;
        var restante = Math.round((parseFloat(cbMonto.value) || 0) * 100) / 100;
        if (restante <= 0) { cajaReparto.hidden = true; return; }

        // Orden: desde el pago elegido hacia adelante y, si sobra, los anteriores pendientes
        var orden = plan.slice();
        var inicio = cbParcialidad ? parseInt(cbParcialidad.value, 10) : NaN;
        var pos = orden.findIndex(function (p) { return p.id === inicio; });
        if (pos > 0) orden = orden.slice(pos).concat(orden.slice(0, pos));

        var lineas = [];
        orden.forEach(function (p) {
            if (restante <= 0.009 || p.saldo <= 0.009) return;
            var toma = Math.min(p.saldo, restante);
            restante = Math.round((restante - toma) * 100) / 100;
            var resta = Math.round((p.saldo - toma) * 100) / 100;
            lineas.push('<div>' + esc(p.nombre) + ': <b>' + dinero(toma) + '</b> '
                + (resta <= 0.009 ? '<span style="color:var(--green)">(queda liquidado)</span>' : '<span style="color:var(--accent)">(le restan ' + dinero(resta) + ')</span>') + '</div>');
        });

        if (!lineas.length) { cajaReparto.hidden = true; return; }
        cajaReparto.innerHTML = '<div style="font-weight:600; margin-top:6px;">' + (lineas.length > 1 ? 'El recibo será por ' + dinero(parseFloat(cbMonto.value)) + ' y se aplica a ' + lineas.length + ' pagos:' : 'Se aplica a:') + '</div>' + lineas.join('')
            + (restante > 0.009 ? '<div style="color:var(--danger)">Sobran ' + dinero(restante) + ' sin pago al cual aplicar.</div>' : '');
        cajaReparto.hidden = false;
    }

    if (cbMonto) {
        cbMonto.addEventListener('input', mostrarReparto);
        if (cbParcialidad) cbParcialidad.addEventListener('change', mostrarReparto);
    }

    // La suma del calendario no puede pasar del total de la venta: aviso y
    // botón de guardar desactivado mientras no cuadre (el servidor también lo revisa).
    var PLAN_EXIGIBLE = {{ number_format($venta->montoExigible(), 2, '.', '') }};
    var PLAN_SUMA = {{ number_format((float) $venta->pagos->sum('monto'), 2, '.', '') }};
    var dineroC = function (n) { return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    function revisarCuadre(modal, input, montoAntes) {
        var aviso = modal.querySelector('[data-cuadre]');
        var btn = modal.querySelector('button[type="submit"]');
        var otros = Math.round((PLAN_SUMA - montoAntes) * 100) / 100;
        var nuevo = parseFloat(input.value) || 0;
        var suma = Math.round((otros + nuevo) * 100) / 100;
        var antes = Math.round((otros + montoAntes) * 100) / 100;
        var pasa = suma > PLAN_EXIGIBLE + 0.009 && suma > antes + 0.009;
        var cabe = Math.max(0, Math.round((PLAN_EXIGIBLE - otros) * 100) / 100);

        aviso.hidden = !pasa;
        btn.disabled = pasa;
        input.classList.toggle('is-invalido', pasa);
        if (pasa) {
            aviso.innerHTML = '<b>La suma de los pagos no cuadra.</b> Con este monto el calendario suma <b>' + dineroC(suma)
                + '</b> y la venta es de <b>' + dineroC(PLAN_EXIGIBLE) + '</b>. '
                + (cabe > 0 ? 'Este pago puede ser de máximo <b>' + dineroC(cabe) + '</b>.' : 'Ya no queda nada por repartir en el calendario.');
        }
    }

    var mNuevaPar = document.getElementById('modalParcialidad');
    var inNuevaPar = document.getElementById('cbPMonto');
    if (mNuevaPar && inNuevaPar) {
        inNuevaPar.addEventListener('input', function () { revisarCuadre(mNuevaPar, inNuevaPar, 0); });
        // Al abrir, sugiere lo que falta por repartir.
        document.querySelectorAll('[data-abrir="modalParcialidad"]').forEach(function (b) {
            b.addEventListener('click', function () {
                var falta = Math.round((PLAN_EXIGIBLE - PLAN_SUMA) * 100) / 100;
                if (!inNuevaPar.value && falta > 0) inNuevaPar.value = falta.toFixed(2);
                revisarCuadre(mNuevaPar, inNuevaPar, 0);
            });
        });
    }
    var inEditPar = document.getElementById('cbEMonto');
    if (inEditPar) {
        inEditPar.addEventListener('input', function () {
            var m = document.getElementById('modalEditarParcialidad');
            revisarCuadre(m, inEditPar, parseFloat(m.dataset.montoAntes || '0'));
        });
    }

    // Editar parcialidad
    var mEditar = document.getElementById('modalEditarParcialidad');

    document.querySelectorAll('[data-editar-parcialidad]').forEach(function (b) {
        b.addEventListener('click', function () {
            var form = mEditar.querySelector('[data-form]');
            form.action = b.dataset.url;

            mEditar.querySelector('[data-titulo]').textContent = b.dataset.nombre;
            document.getElementById('cbEFecha').value = b.dataset.fecha || '';
            document.getElementById('cbEMonto').value = b.dataset.monto || '';
            mEditar.dataset.montoAntes = b.dataset.monto || '0';
            revisarCuadre(mEditar, document.getElementById('cbEMonto'), parseFloat(b.dataset.monto || '0'));

            // Si ya tiene dinero encima, se avisa cuál es el piso.
            var cobrado = parseFloat(b.dataset.cobrado || '0');
            var piso = mEditar.querySelector('[data-piso]');

            if (cobrado > 0) {
                piso.textContent = 'Ya tiene $' + cobrado.toFixed(2) + ' cobrados: no puede quedar por debajo.';
                piso.hidden = false;
                document.getElementById('cbEMonto').min = cobrado;
            } else {
                piso.hidden = true;
                document.getElementById('cbEMonto').min = 0;
            }

            abrir(mEditar);
        });
    });

    // Evidencias: nombre del archivo y arrastrar
    var input = document.getElementById('cbEvidencias');
    var zona = document.querySelector('[data-drop]');

    if (input && zona) {
        var etiqueta = zona.querySelector('[data-nombre]');

        function mostrar(archivos) {
            if (!archivos || !archivos.length) return;
            etiqueta.textContent = archivos.length === 1
                ? archivos[0].name
                : archivos.length + ' archivos elegidos';
        }

        input.addEventListener('change', function () { mostrar(input.files); });

        ['dragenter', 'dragover'].forEach(function (ev) {
            zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.add('is-encima'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.remove('is-encima'); });
        });
        zona.addEventListener('drop', function (e) {
            if (!e.dataTransfer.files.length) return;
            window.sumarArchivos(input, e.dataTransfer.files);
            mostrar(input.files);
        });
    }

    // Confirmación antes de cancelar un cobro (modal en vez de confirm nativo)
    document.querySelectorAll('[data-confirmar]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (f.dataset.cmDone === '1') { f.dataset.cmDone = ''; return; }
            e.preventDefault();
            window.confirmModal({ message: f.dataset.confirmar }).then(function (ok) {
                if (ok) { f.dataset.cmDone = '1'; f.requestSubmit ? f.requestSubmit() : f.submit(); }
            });
        });
    });
})();
</script>
