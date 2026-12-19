{{--
    Archivos que se van sumando.
    Por omisión, un <input type="file" multiple> se queda solo con la última
    selección: si eliges un archivo y luego otro, el primero se pierde y al
    final solo se sube uno. Con data-acumular cada selección (o lo que se
    arrastra) se suma a la anterior, se ve la lista y se puede quitar uno.

    Uso: <input type="file" name="x[]" multiple data-acumular data-max="5">
    Para arrastrar desde otro lado: window.sumarArchivos(input, files).
--}}
@once
<style>
    .arch-lista { display:flex; flex-direction:column; gap:4px; margin-top:6px; }
    .arch-lista:empty { display:none; }
    .arch-item { display:flex; align-items:center; gap:8px; padding:5px 8px; border:1px solid var(--border); border-radius:8px;
                 background:var(--surface-2, #f6f7f9); font-size:12.5px; font-weight:400; }
    .arch-item span { flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .arch-item small { color:var(--muted); flex:none; }
    .arch-item button { flex:none; border:0; background:none; color:var(--danger, #c0392b); cursor:pointer; font-size:12px; padding:2px 4px; }
    .arch-aviso { font-size:12px; color:var(--danger, #c0392b); margin-top:4px; }
</style>
<script>
(function () {
    if (window.sumarArchivos) return;

    function peso(b) { return b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1) + ' MB'; }

    function lista(input) {
        var l = input._archLista;
        if (!l) {
            l = document.createElement('div');
            l.className = 'arch-lista';
            // Dentro de un <label> la lista quedaría como parte del clic: va después.
            var ancla = input.closest('label') || input;
            ancla.insertAdjacentElement('afterend', l);
            input._archLista = l;
        }
        return l;
    }

    function pintar(input, aviso) {
        var l = lista(input);
        l.textContent = '';
        Array.prototype.forEach.call(input.files, function (f, i) {
            var fila = document.createElement('div');
            fila.className = 'arch-item';
            fila.innerHTML = '<span></span><small></small><button type="button" title="Quitar">Quitar</button>';
            fila.querySelector('span').textContent = f.name;
            fila.querySelector('small').textContent = peso(f.size);
            fila.querySelector('button').addEventListener('click', function () { quitar(input, i); });
            l.appendChild(fila);
        });
        if (aviso) {
            var p = document.createElement('div');
            p.className = 'arch-aviso';
            p.textContent = aviso;
            l.appendChild(p);
        }
        input._archGuardados = Array.prototype.slice.call(input.files);
        input.dispatchEvent(new CustomEvent('archivos:cambio', { bubbles: true }));
    }

    function poner(input, archivos) {
        var dt = new DataTransfer();
        archivos.forEach(function (f) { dt.items.add(f); });
        input._archOcupado = true;
        input.files = dt.files;
        input._archOcupado = false;
    }

    function quitar(input, i) {
        var todos = (input._archGuardados || []).slice();
        todos.splice(i, 1);
        poner(input, todos);
        pintar(input);
    }

    // Suma archivos nuevos a los que ya tenía (sin repetir el mismo archivo).
    window.sumarArchivos = function (input, nuevos) {
        var max = parseInt(input.dataset.max || '0', 10) || Infinity;
        var todos = (input._archGuardados || []).slice();
        var aviso = '';
        Array.prototype.forEach.call(nuevos, function (f) {
            var repetido = todos.some(function (t) { return t.name === f.name && t.size === f.size && t.lastModified === f.lastModified; });
            if (repetido) return;
            if (todos.length >= max) { aviso = 'Máximo ' + max + ' archivos: no se agregaron todos.'; return; }
            todos.push(f);
        });
        poner(input, todos);
        pintar(input, aviso);
    };

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.matches || !input.matches('input[type=file][data-acumular]') || input._archOcupado) return;
        var nuevos = Array.prototype.slice.call(input.files);
        if (!nuevos.length) { poner(input, input._archGuardados || []); pintar(input); return; } // canceló el selector: se quedan los de antes
        input._archGuardados = input._archGuardados || [];
        window.sumarArchivos(input, nuevos);
    }, true);

    // Al vaciar el formulario (form.reset() o value = '') también se limpia la lista.
    document.addEventListener('reset', function (e) {
        e.target.querySelectorAll && e.target.querySelectorAll('input[type=file][data-acumular]').forEach(function (i) {
            setTimeout(function () { i._archGuardados = []; pintar(i); });
        });
    }, true);
    window.limpiarArchivos = function (input) { poner(input, []); pintar(input); };
})();
</script>
@endonce
