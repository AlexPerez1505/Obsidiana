{{--
    Motor de un listado filtrable. Es genérico: no sabe de clientes ni de
    fichas, solo lee los data-* de cada fila.

    Espera en la página:
      #fBuscar              caja de texto            (opcional)
      #fConteo              donde va "Mostrando N …" (opcional)
      #fChips               contenedor de chips      (opcional)
      #fVacio               aviso de "nada coincide"  (opcional)
      [data-view-list] / [data-view-cards]           (opcional)
      .f-row                cada fila, en las dos vistas
      [data-flt]            bloque con [data-flt-toggle], [data-flt-panel] y [data-flt-count]
      #fLimpiar, [data-limpiar-filtros]              (opcional)

    Y en cada fila, los data-* que se quieran filtrar:
      data-buscar   texto ya en minúsculas para la búsqueda libre
      data-fecha    Y-m-d, para el rango
      data-<campo>  cualquier campo declarado en un checkbox data-f="<campo>"
      data-<pref>   "1" o "0", para los checkbox de data-f="pref"
      data-<campo>  texto en minúsculas, para una caja data-f-texto="<campo>"
                    (filtra por "contiene": sirve para campos libres como
                    la dirección, donde no hay lista de valores que ofrecer)

    Parámetros del include:
      $singular, $plural   para el texto del conteo
      $estadoCampo         data-* que comparan los accesos rápidos (por defecto "activo")
      $etiquetas           mapa valor => texto para los chips
--}}

@php
    $cfg = [
        'formServidor' => $formServidor ?? null,
        'singular' => $singular ?? 'registro',
        'plural' => $plural ?? 'registros',
        'estadoCampo' => $estadoCampo ?? 'activo',
        'etiquetas' => $etiquetas ?? [],

        /*
        | Qué acceso rápido queda encendido al limpiar los filtros.
        |
        | En Clientes es el primero, porque lo normal es ver solo los
        | activos. En pantallas donde los accesos son alternativas entre sí
        | (hojalatería / mantenimiento, entradas / salidas) dejar uno
        | encendido esconde la mitad de las cosas justo cuando el usuario
        | pidió ver todo. Ahí se manda null y limpiar deja limpio.
        */
        'toggleInicial' => array_key_exists('toggleInicial', get_defined_vars()) ? $toggleInicial : 0,
    ];
@endphp

<script>
(function () {
    var CFG = @json($cfg);

    var formServidor = CFG.formServidor ? document.getElementById(CFG.formServidor) : null;
    var buscar = document.getElementById('fBuscar');
    var conteo = document.getElementById('fConteo');
    var chips = document.getElementById('fChips');
    var vacio = document.getElementById('fVacio');
    var lista = document.querySelector('[data-view-list]');
    var tarjetas = document.querySelector('[data-view-cards]');

    var checks = Array.prototype.slice.call(document.querySelectorAll('.flt-panel input[type="checkbox"]'));
    var desde = document.querySelector('[data-f="desde"]');
    var hasta = document.querySelector('[data-f="hasta"]');
    var toggles = Array.prototype.slice.call(document.querySelectorAll('.flt-tgl'));
    var textos = Array.prototype.slice.call(document.querySelectorAll('.flt-panel [data-f-texto]'));
    var panelEstadoKey = 'filtros-abiertos:' + (CFG.formServidor || 'local');

    function restaurarPanel() {
        try {
            if (sessionStorage.getItem(panelEstadoKey) !== '1') return;
            var bloque = document.querySelector('[data-flt]');
            var panel = bloque && bloque.querySelector('[data-flt-panel]');
            var boton = bloque && bloque.querySelector('[data-flt-toggle]');
            if (panel && boton) {
                panel.hidden = false;
                boton.setAttribute('aria-expanded', 'true');
            }
            sessionStorage.removeItem(panelEstadoKey);
        } catch (e) {}
    }

    function etiqueta(valor) {
        return CFG.etiquetas[valor] || valor;
    }

    function marcados(grupo) {
        return checks.filter(function (c) { return c.dataset.f === grupo && c.checked; })
                     .map(function (c) { return c.value; });
    }

    /** Todos los grupos de checkbox que hay, menos las preferencias. */
    function grupos() {
        var vistos = {};
        checks.forEach(function (c) {
            if (c.dataset.f && c.dataset.f !== 'pref') vistos[c.dataset.f] = true;
        });
        return Object.keys(vistos);
    }

    // Los dos accesos rápidos funcionan como par: si ambos están encendidos
    // (o ambos apagados) no se filtra por estado.
    function estadosActivos() {
        var on = toggles.filter(function (t) { return t.classList.contains('is-on'); })
                        .map(function (t) { return t.dataset.valor; });
        return on.length === 1 ? on : [];
    }

    /** Cajas de texto por campo con algo escrito: { campo: "texto" }. */
    function textosEscritos() {
        var escritos = {};
        textos.forEach(function (t) {
            var v = (t.value || '').toLowerCase().trim();
            if (v) escritos[t.dataset.fTexto] = v;
        });
        return escritos;
    }

    /*
     * Búsqueda "como Google": cada palabra se busca por separado, en
     * cualquier orden y en cualquier parte del texto, sin importar acentos
     * ni letras que suenan igual ("dias" encuentra "Díaz", "ernan" a
     * "Hernández"). Mismas reglas que App\Support\BusquedaLibre.
     */
    var SONIDOS = [['ll', 'y'], ['qu', 'k'], ['ce', 'se'], ['ci', 'si'], ['z', 's'], ['v', 'b'], ['h', '']];
    function normalizar(t) {
        t = (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        SONIDOS.forEach(function (s) { t = t.split(s[0]).join(s[1]); });
        return t;
    }
    function palabras(t) {
        return (t || '').trim().split(/\s+/)
            .map(function (p) { return normalizar(p.replace(/^[.,;:()"']+|[.,;:()"']+$/g, '')); })
            .filter(function (p) { return p !== ''; });
    }
    function coincide(fila, buscadas) {
        if (!buscadas.length) return true;
        var base = fila.dataset.buscar || '';
        // Se normaliza una vez por fila; si la fila cambia (tiempo real), se rehace.
        if (fila._buscarBase !== base) { fila._buscarBase = base; fila._buscarNorm = normalizar(base); }
        for (var i = 0; i < buscadas.length; i++) {
            if (fila._buscarNorm.indexOf(buscadas[i]) === -1) return false;
        }
        return true;
    }

    function filtrar() {
        var texto = buscar ? (buscar.value || '').toLowerCase().trim() : '';
        var buscadas = palabras(texto);
        var prefs = marcados('pref');
        var estados = estadosActivos();
        var fDesde = desde ? desde.value : '';
        var fHasta = hasta ? hasta.value : '';
        var porTexto = textosEscritos();

        var seleccion = {};
        grupos().forEach(function (g) { seleccion[g] = marcados(g); });

        if (formServidor) {
            var estadoInput = formServidor.querySelector('[name="estado"]');
            if (estadoInput) estadoInput.value = estados[0] || '';
            pintarContadores(fDesde, fHasta);
            pintarChips(seleccion, prefs, estados, fDesde, fHasta, texto, porTexto);
            formServidor.querySelectorAll('[data-catalogo]').forEach(function (select) {
                if (select.value) chip(select.parentElement.firstChild.textContent.trim() + ': ' + select.selectedOptions[0].textContent, function () {
                    select.value = '';
                    select.dispatchEvent(new Event('change'));
                });
            });
            if (chips) chips.hidden = chips.children.length === 0;
            return;
        }

        var visibles = 0;

        document.querySelectorAll('.f-row').forEach(function (fila) {
            var d = fila.dataset;
            var ok = true;

            if (!coincide(fila, buscadas)) ok = false;

            if (ok) {
                for (var g in seleccion) {
                    if (seleccion[g].length && seleccion[g].indexOf(d[g]) === -1) { ok = false; break; }
                }
            }

            // Un campo de texto exige que la fila lo contenga.
            if (ok) {
                for (var campo in porTexto) {
                    if ((d[campo] || '').indexOf(porTexto[campo]) === -1) { ok = false; break; }
                }
            }

            // Una preferencia exige que su bandera esté encendida en la fila.
            if (ok) {
                for (var i = 0; i < prefs.length; i++) {
                    if (d[prefs[i]] !== '1') { ok = false; break; }
                }
            }

            if (ok && estados.length && estados.indexOf(d[CFG.estadoCampo]) === -1) ok = false;
            if (ok && fDesde && !(d.fecha && d.fecha >= fDesde)) ok = false;
            if (ok && fHasta && !(d.fecha && d.fecha <= fHasta)) ok = false;

            fila.style.display = ok ? '' : 'none';

            // Cada registro aparece dos veces (lista y tarjetas): se cuenta una.
            if (ok && (!lista || fila.closest('[data-view-list]'))) visibles++;
        });

        if (conteo) {
            conteo.textContent = 'Mostrando ' + visibles + ' ' + (visibles === 1 ? CFG.singular : CFG.plural);
        }

        // Se oculta con una clase, no con 'display': ese lo gobierna el cambio de vista.
        var hayFilas = document.querySelectorAll('.f-row').length > 0;
        var sinResultados = hayFilas && visibles === 0;

        if (vacio) vacio.hidden = !sinResultados;
        if (lista) lista.classList.toggle('f-oculto', sinResultados);
        if (tarjetas) tarjetas.classList.toggle('f-oculto', sinResultados);

        pintarContadores(fDesde, fHasta);
        pintarChips(seleccion, prefs, estados, fDesde, fHasta, texto, porTexto);
    }

    function pintarContadores(fDesde, fHasta) {
        document.querySelectorAll('[data-flt]').forEach(function (bloque) {
            var badge = bloque.querySelector('[data-flt-count]');
            if (!badge) return;

            var n = bloque.querySelectorAll('.flt-panel input[type="checkbox"]:checked').length;

            if (bloque.querySelector('[data-f="desde"]')) {
                if (fDesde) n++;
                if (fHasta) n++;
            }

            bloque.querySelectorAll('[data-f-texto]').forEach(function (t) {
                if ((t.value || '').trim()) n++;
            });

            if (formServidor) {
                bloque.querySelectorAll('[data-catalogo]').forEach(function (select) { if (select.value) n++; });
            }
            badge.textContent = n;
            badge.hidden = n === 0;
        });
    }

    function chip(texto, alQuitar) {
        if (!chips) return;

        var el = document.createElement('span');
        el.className = 'flt-chip';
        el.appendChild(document.createTextNode(texto));

        var x = document.createElement('button');
        x.type = 'button';
        x.setAttribute('aria-label', 'Quitar filtro ' + texto);
        x.textContent = '×';
        x.addEventListener('click', function () {
            alQuitar();
            filtrar();
            if (formServidor) formServidor.requestSubmit();
        });

        el.appendChild(x);
        chips.appendChild(el);
    }

    function quitarCheck(grupo, valor) {
        return function () {
            checks.forEach(function (c) {
                if (c.dataset.f === grupo && c.value === valor) c.checked = false;
            });
        };
    }

    function quitarTexto(campo) {
        return function () {
            textos.forEach(function (t) {
                if (t.dataset.fTexto === campo) t.value = '';
            });
        };
    }

    function pintarChips(seleccion, prefs, estados, fDesde, fHasta, texto, porTexto) {
        if (!chips) return;

        chips.textContent = '';

        if (texto) chip('Búsqueda: ' + texto, function () { buscar.value = ''; });

        for (var g in seleccion) {
            seleccion[g].forEach(function (v) {
                // Un valor vacío es la opción "sin …": su texto viene de las
                // etiquetas con la llave "<campo>:" (ej. "congreso:").
                chip(v === '' ? etiqueta(g + ':') : etiqueta(g) + ': ' + v, quitarCheck(g, v));
            });
        }

        for (var campo in porTexto) {
            chip(etiqueta(campo) + ': ' + porTexto[campo], quitarTexto(campo));
        }

        prefs.forEach(function (v) { chip(etiqueta(v), quitarCheck('pref', v)); });

        estados.forEach(function (v) {
            chip(etiqueta('estado:' + v), function () {
                toggles.forEach(function (t) { t.classList.add('is-on'); t.setAttribute('aria-pressed', 'true'); });
            });
        });

        if (fDesde) chip('Desde ' + fDesde, function () { desde.value = ''; });
        if (fHasta) chip('Hasta ' + fHasta, function () { hasta.value = ''; });

        chips.hidden = chips.children.length === 0;
    }

    // ---------- Apertura y cierre de los paneles ----------
    function cerrarPaneles(excepto) {
        document.querySelectorAll('[data-flt]').forEach(function (bloque) {
            if (bloque === excepto) return;
            bloque.querySelector('[data-flt-panel]').hidden = true;
            bloque.querySelector('[data-flt-toggle]').setAttribute('aria-expanded', 'false');
        });
    }

    document.querySelectorAll('[data-flt]').forEach(function (bloque) {
        var boton = bloque.querySelector('[data-flt-toggle]');
        var panel = bloque.querySelector('[data-flt-panel]');

        boton.addEventListener('click', function (e) {
            e.stopPropagation();
            var abrir = panel.hidden;
            cerrarPaneles(bloque);
            panel.hidden = !abrir;
            boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        });

        panel.addEventListener('click', function (e) { e.stopPropagation(); });
    });

    document.addEventListener('click', function () { cerrarPaneles(null); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarPaneles(null);
    });

    // ---------- Eventos de los controles ----------
    if (buscar) buscar.addEventListener('input', filtrar);
    checks.forEach(function (c) { c.addEventListener('change', filtrar); });
    [desde, hasta].forEach(function (c) { if (c) c.addEventListener('change', filtrar); });
    textos.forEach(function (t) { t.addEventListener('input', filtrar); });

    if (formServidor) {
        formServidor.querySelectorAll('[data-catalogo]').forEach(function (select) {
            select.addEventListener('change', function () { queueMicrotask(filtrar); });
        });
    }

    toggles.forEach(function (t) {
        t.addEventListener('click', function () {
            var on = !t.classList.contains('is-on');
            t.classList.toggle('is-on', on);
            t.setAttribute('aria-pressed', on ? 'true' : 'false');
            filtrar();
            if (formServidor) formServidor.requestSubmit();
        });
    });

    function limpiar() {
        if (buscar) buscar.value = '';
        checks.forEach(function (c) { c.checked = false; });
        if (desde) desde.value = '';
        if (hasta) hasta.value = '';
        textos.forEach(function (t) { t.value = ''; });
        if (formServidor) {
            formServidor.querySelectorAll('[data-catalogo]').forEach(function (select) { select.value = ''; });
            formServidor.querySelector('[data-catalogo="tipo"]').dispatchEvent(new Event('change'));
        }
        toggles.forEach(function (t, i) {
            // Cuál queda encendido lo decide cada pantalla; con null, ninguno.
            var on = CFG.toggleInicial !== null && i === CFG.toggleInicial;
            t.classList.toggle('is-on', on);
            t.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        filtrar();
        if (formServidor) formServidor.requestSubmit();
    }

    document.querySelectorAll('#fLimpiar, [data-limpiar-filtros]').forEach(function (b) {
        b.addEventListener('click', limpiar);
    });

    filtrar();

    // Las filas que llegan en tiempo real respetan los filtros puestos.
    document.addEventListener('obs:vivo', filtrar);
    restaurarPanel();
})();
</script>


{{-- El menú de tres puntos vive en su propio partial: lo usan también
     listados que no llevan filtros, como Productos. --}}
@include('partials.row-menu')
