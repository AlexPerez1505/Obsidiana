{{--
    Pago dividido en varias formas (ej. mitad en efectivo y mitad por transferencia).

    Va dentro del formulario de pago. El formulario marca:
      [data-fp-monto]   el campo del monto total (se vuelve la suma, de solo lectura)
      [data-fp-simple]  el método y la referencia de una sola forma (se esconden al dividir)
    Sigue siendo UN solo pago: un cobro, un recibo, una aprobación.
--}}
@php
    $fpMetodos = \App\Models\Cobro::METODOS;
    $fpViejas = collect(old('formas', []))->filter(fn ($f) => filled($f['metodo'] ?? null))->values();
@endphp

<button type="button" class="fp-abrir" data-fp-abrir @if ($fpViejas->count() >= 2) hidden @endif>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
    Pagó con dos formas <span>(ej. mitad en efectivo y mitad por transferencia)</span>
</button>

<div class="fp" data-fp data-fp-viejas='@json($fpViejas)' @if ($fpViejas->count() < 2) hidden @endif>
    <div class="fp-cab">
        <b>¿Cómo pagó?</b>
        <button type="button" class="fp-link" data-fp-cerrar>Volver a una sola forma</button>
    </div>
    <p class="fp-ayuda">Escribe cuánto entró por cada forma. El total se suma solo y queda como <b>un solo pago con un solo recibo</b>.</p>

    <div class="fp-filas" data-fp-filas></div>

    <template data-fp-fila>
        <div class="fp-fila">
            <select data-fp-campo="metodo" aria-label="Forma de pago">
                @foreach ($fpMetodos as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <div class="fp-peso"><span>$</span><input type="number" data-fp-campo="monto" step="0.01" min="0.01" placeholder="0.00" aria-label="Monto de esta forma"></div>
            <input type="text" data-fp-campo="referencia" maxlength="120" placeholder="Referencia (opcional)" aria-label="Referencia de esta forma">
            <button type="button" class="fp-x" data-fp-quitar aria-label="Quitar esta forma" title="Quitar">×</button>
        </div>
    </template>

    <button type="button" class="fp-link" data-fp-mas>+ Agregar otra forma</button>
    <div class="fp-suma" data-fp-suma></div>
</div>

@once
<style>
    .fp-abrir { display:inline-flex; align-items:center; gap:6px; margin:8px 0 2px; padding:0; border:0; background:none;
                color:var(--primary); font:inherit; font-size:13px; font-weight:600; cursor:pointer; text-align:left; }
    .fp-abrir svg { width:14px; height:14px; flex:none; }
    .fp-abrir span { color:var(--muted); font-weight:400; }
    .fp-abrir:hover { text-decoration:underline; }
    .fp { margin:10px 0 4px; padding:12px; border:1px solid var(--border); border-radius:10px; background:var(--surface-2); }
    .fp-cab { display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:13.5px; }
    .fp-ayuda { margin:4px 0 10px; color:var(--muted); font-size:12px; line-height:1.4; font-weight:400; }
    .fp-filas { display:flex; flex-direction:column; gap:8px; }
    .fp-fila { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr) minmax(0,1.3fr) 28px; gap:6px; align-items:center; }
    .fp-fila select, .fp-fila input { width:100%; min-width:0; box-sizing:border-box; padding:8px 9px; border:1px solid var(--border);
        border-radius:8px; background:var(--surface); color:var(--text); font:inherit; font-size:13.5px; font-weight:400; margin:0; }
    .fp-peso { position:relative; }
    .fp-peso span { position:absolute; left:9px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:13px; pointer-events:none; }
    .fp-peso input { padding-left:20px; text-align:right; }
    .fp-x { width:28px; height:28px; border:0; border-radius:7px; background:transparent; color:var(--muted); font-size:18px; line-height:1; cursor:pointer; }
    .fp-x:hover { background:var(--danger-soft); color:var(--danger); }
    .fp-x[disabled] { visibility:hidden; }
    .fp-link { padding:0; border:0; background:none; color:var(--primary); font:inherit; font-size:12.5px; font-weight:600; cursor:pointer; margin-top:8px; }
    .fp-cab .fp-link { margin-top:0; color:var(--muted); font-weight:500; }
    .fp-suma { margin-top:10px; padding-top:9px; border-top:1px dashed var(--border); font-size:13px; line-height:1.5; }
    .fp-suma b { font-weight:650; }
    .fp-suma .mal { color:var(--danger); }
    .fp-suma .ok { color:var(--green); }
    [data-fp-monto][readonly] { background:var(--surface-2); }
    /* Lo oculto se oculta aunque el formulario le ponga display propio. */
    [data-fp-simple][hidden], .fp-abrir[hidden], .fp[hidden], .fp-link[hidden] { display:none !important; }
    @media (max-width:520px) { .fp-fila { grid-template-columns:1fr 1fr 28px; } .fp-fila [data-fp-campo="referencia"] { grid-column:1 / 3; grid-row:2; } }
</style>
<script>
(function () {
    if (window.__fpListo) return; window.__fpListo = true;
    const NOMBRES = @json($fpMetodos);
    const dinero = n => '$' + (Math.round(n * 100) / 100).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function partes(form) {
        return {
            caja: form.querySelector('[data-fp]'),
            abrir: form.querySelector('[data-fp-abrir]'),
            filas: form.querySelector('[data-fp-filas]'),
            tpl: form.querySelector('[data-fp-fila]'),
            monto: form.querySelector('[data-fp-monto]'),
            simples: form.querySelectorAll('[data-fp-simple]'),
            suma: form.querySelector('[data-fp-suma]'),
        };
    }

    // Los nombres formas[0][metodo]… se rehacen cada vez para que no queden huecos.
    function renumerar(p) {
        p.filas.querySelectorAll('.fp-fila').forEach((fila, i) => {
            fila.querySelectorAll('[data-fp-campo]').forEach(c => { c.name = 'formas[' + i + '][' + c.dataset.fpCampo + ']'; });
        });
        const n = p.filas.children.length;
        p.filas.querySelectorAll('[data-fp-quitar]').forEach(b => { b.disabled = n <= 2; });
        p.caja.querySelector('[data-fp-mas]').hidden = n >= {{ \App\Support\FormasDePago::MAX }};
    }

    function agregar(p, metodo, monto, referencia) {
        const fila = p.tpl.content.firstElementChild.cloneNode(true);
        fila.querySelector('[data-fp-campo="metodo"]').value = metodo || 'efectivo';
        if (monto) fila.querySelector('[data-fp-campo="monto"]').value = monto;
        if (referencia) fila.querySelector('[data-fp-campo="referencia"]').value = referencia;
        p.filas.appendChild(fila);
        renumerar(p);
    }

    function recalcular(p) {
        let total = 0; const textos = [];
        p.filas.querySelectorAll('.fp-fila').forEach(fila => {
            const m = parseFloat(fila.querySelector('[data-fp-campo="monto"]').value) || 0;
            total += m;
            if (m > 0) textos.push(NOMBRES[fila.querySelector('[data-fp-campo="metodo"]').value] + ' <b>' + dinero(m) + '</b>');
        });
        total = Math.round(total * 100) / 100;
        p.monto.value = total > 0 ? total.toFixed(2) : '';
        p.monto.dispatchEvent(new Event('input', { bubbles: true }));

        const max = parseFloat(p.monto.max);
        let estado = '';
        if (!isNaN(max) && total > max + 0.009) estado = '<div class="mal">Pasa de lo que falta por pagar (' + dinero(max) + ').</div>';
        else if (textos.length < 2) estado = '<div class="mal">Escribe el monto de al menos dos formas.</div>';
        else estado = '<div class="ok">Se registrará un solo pago de ' + dinero(total) + '.</div>';
        p.suma.innerHTML = (textos.length ? textos.join(' + ') + ' = <b>' + dinero(total) + '</b>' : 'Aún no hay montos.') + estado;
    }

    function abrir(p, viejas) {
        const total = parseFloat(p.monto.value) || 0;
        p.filas.innerHTML = '';
        if (viejas && viejas.length >= 2) {
            viejas.forEach(f => agregar(p, f.metodo, f.monto, f.referencia));
        } else {
            // Mitad y mitad como punto de partida: es lo más común.
            const mitad = total > 0 ? Math.round(total * 50) / 100 : '';
            agregar(p, 'efectivo', mitad || '', '');
            agregar(p, 'transferencia', total > 0 ? (Math.round((total - mitad) * 100) / 100) : '', '');
        }
        p.caja.hidden = false; p.abrir.hidden = true;
        p.simples.forEach(s => { s.hidden = true; s.querySelectorAll('select, input').forEach(c => { c.disabled = true; }); });
        p.monto.readOnly = true;
        recalcular(p);
        p.filas.querySelector('[data-fp-campo="monto"]')?.focus();
    }

    function cerrar(p) {
        p.filas.innerHTML = '';
        p.caja.hidden = true; p.abrir.hidden = false;
        p.simples.forEach(s => { s.hidden = false; s.querySelectorAll('select, input').forEach(c => { c.disabled = false; }); });
        p.monto.readOnly = false;
    }

    document.addEventListener('click', function (e) {
        const form = e.target.closest('form');
        if (!form || !form.querySelector('[data-fp]')) return;
        const p = partes(form);
        if (e.target.closest('[data-fp-abrir]')) { abrir(p); return; }
        if (e.target.closest('[data-fp-cerrar]')) { cerrar(p); return; }
        if (e.target.closest('[data-fp-mas]')) { agregar(p, 'tarjeta', '', ''); recalcular(p); return; }
        const q = e.target.closest('[data-fp-quitar]');
        if (q && !q.disabled) { q.closest('.fp-fila').remove(); renumerar(p); recalcular(p); }
    });
    document.addEventListener('input', function (e) {
        if (!e.target.closest('[data-fp-filas]')) return;
        recalcular(partes(e.target.closest('form')));
    });
    document.addEventListener('change', function (e) {
        if (!e.target.closest('[data-fp-filas]')) return;
        recalcular(partes(e.target.closest('form')));
    });
    // No se manda un pago dividido que no cuadra.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        const caja = form.querySelector && form.querySelector('[data-fp]');
        if (!caja || caja.hidden) return;
        const p = partes(form);
        const llenas = [...p.filas.querySelectorAll('[data-fp-campo="monto"]')].filter(i => parseFloat(i.value) > 0).length;
        const max = parseFloat(p.monto.max);
        if (llenas < 2 || (!isNaN(max) && parseFloat(p.monto.value) > max + 0.009)) {
            e.preventDefault(); e.stopImmediatePropagation();
            recalcular(p);
            if (window.showToast) window.showToast('Revisa el pago dividido: ' + p.suma.querySelector('.mal')?.textContent, 'error');
        }
    }, true);

    // Si el servidor regresó el formulario con errores, se reabre como estaba.
    document.querySelectorAll('[data-fp]').forEach(caja => {
        const viejas = JSON.parse(caja.dataset.fpViejas || '[]');
        if (viejas.length >= 2) abrir(partes(caja.closest('form')), viejas);
    });
})();
</script>
@endonce
