{{--
    Tomar una refacción sin esperar autorización.

    Variables:
      $accion    URL a la que se manda (POST).
      $catalogo  Refaccion[] con id, name, subtype, stock.
      $ocultos   (opcional) campos extra ['tipo' => 'refaccion'].
      $ancla     (opcional) id único para esta forma en la página.
--}}
@php
    $ancla = $ancla ?? 'rt'.uniqid();
    $ocultos = $ocultos ?? [];
@endphp
<form method="POST" action="{{ $accion }}" class="rt" data-rt data-live="off">
    @csrf
    @foreach ($ocultos as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach

    <div class="rt-tabs" role="radiogroup" aria-label="De dónde sale la refacción">
        <label><input type="radio" name="origen" value="inventario" @checked(old('origen', 'inventario') === 'inventario')><span>Del inventario</span></label>
        <label><input type="radio" name="origen" value="fuera" @checked(old('origen') === 'fuera')><span>No está en inventario</span></label>
        <label><input type="radio" name="origen" value="comprar" @checked(old('origen') === 'comprar')><span>Para comprar</span></label>
    </div>

    <div class="rt-fila">
        <div class="rt-campo" data-rt-inv>
            <input type="text" list="{{ $ancla }}-lista" placeholder="Busca la refacción del inventario…" autocomplete="off" data-rt-buscar data-no-mayus>
            <input type="hidden" name="refaccion_id" data-rt-id>
            <datalist id="{{ $ancla }}-lista">
                @foreach ($catalogo as $r)
                    <option value="{{ $r->name }}{{ $r->subtype ? ' · '.$r->subtype : '' }}" data-id="{{ $r->id }}" data-stock="{{ (int) $r->stock }}">{{ (int) $r->stock > 0 ? 'Quedan '.(int) $r->stock : 'Sin existencias' }}</option>
                @endforeach
            </datalist>
            <small class="rt-hint" data-rt-hint>Se descuenta del inventario al agregarla.</small>
        </div>
        <div class="rt-campo" data-rt-libre hidden>
            <input type="text" name="descripcion" maxlength="500" placeholder="¿Qué refacción es? Ej. Lámpara de xenón 300 W" data-rt-desc data-no-mayus>
            <small class="rt-hint" data-rt-hint-libre></small>
        </div>
        <input type="number" name="cantidad" min="1" max="999" value="1" class="rt-cant" title="Cantidad" aria-label="Cantidad">
        <button type="submit" class="btn" data-rt-boton>Tomar</button>
    </div>
</form>

@once
@push('head')
<style>
    .rt { display:grid; gap:10px; }
    .rt-tabs { display:inline-flex; flex-wrap:wrap; gap:4px; padding:4px; border-radius:10px; background:var(--surface-2, #f4f4f5); justify-self:start; }
    .rt-tabs label { margin:0; cursor:pointer; }
    .rt-tabs input { position:absolute; opacity:0; pointer-events:none; }
    .rt-tabs span { display:block; padding:7px 12px; border-radius:7px; font-size:13px; font-weight:600; color:var(--muted); }
    .rt-tabs input:checked + span { background:var(--surface, #fff); color:var(--text); box-shadow:0 1px 3px rgba(15,23,42,.12); }
    .rt-tabs input:focus-visible + span { outline:2px solid var(--primary); }
    .rt-fila { display:flex; gap:8px; align-items:flex-start; flex-wrap:wrap; }
    .rt-campo { flex:1; min-width:200px; display:grid; gap:4px; }
    .rt-campo[hidden] { display:none; }
    .rt-hint { font-size:12px; color:var(--muted); }
    .rt-hint.mal { color:#dc2626; }
    .rt-cant { width:84px; }
    .rt-origen { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11.5px; font-weight:700; white-space:nowrap; }
    .rt-origen--inventario { background:color-mix(in srgb, #2563eb 14%, transparent); color:#2563eb; }
    .rt-origen--fuera { background:color-mix(in srgb, #64748b 16%, transparent); color:var(--muted); }
    .rt-origen--comprar { background:color-mix(in srgb, #d97706 16%, transparent); color:#d97706; }
    .rt-origen--llego { background:color-mix(in srgb, #16a34a 14%, transparent); color:#16a34a; }
</style>
@endpush
@push('scripts')
<script>
(function () {
    function equipar(form) {
        if (form.dataset.rtListo) return;
        form.dataset.rtListo = '1';
        const buscar = form.querySelector('[data-rt-buscar]');
        const id = form.querySelector('[data-rt-id]');
        const hint = form.querySelector('[data-rt-hint]');
        const hintLibre = form.querySelector('[data-rt-hint-libre]');
        const desc = form.querySelector('[data-rt-desc]');
        const cant = form.querySelector('.rt-cant');
        const boton = form.querySelector('[data-rt-boton]');
        const opciones = {};
        form.querySelectorAll('datalist option').forEach(o => { opciones[o.value] = { id: o.dataset.id, stock: +o.dataset.stock }; });

        function origen() { return form.querySelector('[name=origen]:checked').value; }

        function pintar() {
            const o = origen();
            form.querySelector('[data-rt-inv]').hidden = o !== 'inventario';
            form.querySelector('[data-rt-libre]').hidden = o === 'inventario';
            desc.required = o !== 'inventario';
            boton.textContent = o === 'inventario' ? 'Tomar' : (o === 'comprar' ? 'Pedir' : 'Agregar');
            hintLibre.textContent = o === 'comprar'
                ? 'Queda en «Por comprar» de Refacciones hasta que alguien marque que llegó.'
                : 'Solo queda anotada en este equipo; no mueve el inventario.';
            elegida();
        }

        function elegida() {
            const op = opciones[buscar.value];
            id.value = op ? op.id : '';
            hint.classList.remove('mal');
            if (origen() !== 'inventario') return;
            if (!buscar.value) { hint.textContent = 'Se descuenta del inventario al tomarla.'; return; }
            if (!op) { hint.textContent = 'Elígela de la lista. Si no está, usa «No está en inventario» o «Para comprar».'; hint.classList.add('mal'); return; }
            if (op.stock <= 0) { hint.textContent = 'Ya no hay existencias: márcala «Para comprar».'; hint.classList.add('mal'); return; }
            cant.max = op.stock;
            hint.textContent = 'Quedan ' + op.stock + '. Se descuenta al tomarla.';
        }

        form.querySelectorAll('[name=origen]').forEach(r => r.addEventListener('change', pintar));
        buscar.addEventListener('input', elegida);
        form.addEventListener('submit', function (e) {
            if (origen() === 'inventario') {
                const op = opciones[buscar.value];
                if (!op || op.stock <= 0 || +cant.value > op.stock) {
                    e.preventDefault();
                    window.showToast && window.showToast(!op ? 'Elige la refacción de la lista del inventario.' : (op.stock <= 0 ? 'Esa refacción ya no tiene existencias.' : 'Solo quedan ' + op.stock + '.'), 'err');
                    buscar.focus();
                }
            } else {
                cant.removeAttribute('max');
            }
        });
        pintar();
    }
    function todo() { document.querySelectorAll('[data-rt]').forEach(equipar); }
    document.addEventListener('DOMContentLoaded', todo);
    document.addEventListener('obs:vivo', todo);
    todo();
})();
</script>
@endpush
@endonce
