{{--
    Subir evidencia de una orden de servicio (diagnóstico o reparación).

    Pensado para el celular: tomar foto o grabar video con la cámara, o
    elegir de la galería, y lo elegido se va SUMANDO (el campo nativo
    reemplazaba lo anterior y se "borraba"). Las fotos HEIC del iPhone se
    convierten a JPG para que se vean en cualquier pantalla. Cada archivo se
    sube por separado con su avance: si uno falla, los demás quedan y el que
    falló sigue en la lista para reintentar.

    Variables: $o (orden), $etapa ('diagnostico'|'reparacion'),
               $momentos (opcional, para reparación), $publica (bool, marcado por omisión).
--}}
<form method="POST" action="{{ route('st.evidencias.store', $o) }}" enctype="multipart/form-data"
      class="sev st-privado" data-sev data-live="off" data-ancla="{{ $etapa === 'reparacion' ? '#reparacion' : '' }}">
    @csrf
    <input type="hidden" name="etapa" value="{{ $etapa }}">

    <div class="sev-cab">
        <span class="st-etq" style="margin:0;">Agregar evidencia</span>
        @if (! empty($momentos))
            <select name="momento" class="sev-momento" aria-label="Momento">
                @foreach ($momentos as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
            </select>
        @endif
    </div>

    <div class="sev-botones">
        <label class="sev-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
            <span>Tomar foto</span>
            <input type="file" accept="image/*" capture="environment" data-sev-input hidden>
        </label>
        <label class="sev-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
            <span>Grabar video</span>
            <input type="file" accept="video/*" capture="environment" data-sev-input hidden>
        </label>
        <label class="sev-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            <span>Elegir archivos</span>
            <input type="file" multiple accept="image/*,video/*,application/pdf,.heic,.heif" data-sev-input hidden>
        </label>
    </div>

    <div class="sev-lista" data-sev-lista hidden></div>

    <div class="sev-pie">
        <label class="sev-check"><input type="checkbox" name="publica" value="1" @checked($publica ?? false)> Compartir con el cliente</label>
        <button type="submit" class="btn" data-sev-enviar disabled>Subir evidencia</button>
    </div>
</form>

@include('structure.gestion_Inventario._subir_fotos')

@once
    @push('head')
        <style>
            .sev { margin-top:14px; padding:14px; border:1px dashed var(--border, #d6dbe3); border-radius:12px; display:flex; flex-direction:column; gap:12px; }
            .sev-cab { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
            .sev-momento { width:auto; min-width:160px; }
            .sev-botones { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:8px; }
            .sev-btn { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; padding:12px 8px; border:1px solid var(--border, #d6dbe3);
                       border-radius:10px; background:var(--surface, #fff); cursor:pointer; font-size:13px; font-weight:600; text-align:center; min-height:72px; margin:0; }
            .sev-btn:hover { border-color:var(--primary, #2563eb); color:var(--primary, #2563eb); }
            .sev-btn svg { width:22px; height:22px; }
            .sev-lista { display:grid; grid-template-columns:repeat(auto-fill, minmax(84px, 1fr)); gap:8px; }
            .sev-item { position:relative; aspect-ratio:1; border-radius:10px; overflow:hidden; background:var(--surface-2, #f1f4f8); border:1px solid var(--border, #d6dbe3); }
            .sev-item img, .sev-item video { width:100%; height:100%; object-fit:cover; display:block; }
            .sev-item .sev-tipo { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; color:var(--muted, #64748b); padding:6px; text-align:center; word-break:break-all; }
            .sev-item .sev-quitar { position:absolute; top:4px; right:4px; width:24px; height:24px; border-radius:50%; border:0; background:rgba(15,23,42,.72); color:#fff; font-size:15px; line-height:1; cursor:pointer; }
            .sev-item .sev-estado { position:absolute; left:0; right:0; bottom:0; padding:3px 6px; font-size:11px; font-weight:600; color:#fff; background:rgba(15,23,42,.72); }
            .sev-item.con-error { border-color:#dc2626; }
            .sev-item.con-error .sev-estado { background:#dc2626; }
            .sev-item .sev-barra { position:absolute; left:0; bottom:0; height:3px; background:var(--primary, #2563eb); transition:width .2s; }
            .sev-pie { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
            .sev-check { display:flex; gap:6px; align-items:center; margin:0; font-size:13px; }
            @media (max-width: 640px) {
                .sev { padding:12px; }
                .sev-pie .btn { width:100%; }
                .sev-lista { grid-template-columns:repeat(3, 1fr); }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
        (function () {
            const MAX_MB = 200;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            // Aviso que deja la subida antes de recargar.
            try {
                const aviso = sessionStorage.getItem('sev-aviso');
                if (aviso) {
                    sessionStorage.removeItem('sev-aviso');
                    document.addEventListener('DOMContentLoaded', () => window.showToast && window.showToast(aviso, 'ok'));
                }
            } catch (e) {}

            function tipo(f) {
                if (/^image\//.test(f.type) || /\.(jpe?g|png|webp|gif|heic|heif)$/i.test(f.name)) return 'foto';
                if (/^video\//.test(f.type) || /\.(mp4|mov|m4v|3gp|webm)$/i.test(f.name)) return 'video';
                return 'doc';
            }

            function equipar(form) {
                if (form.dataset.sevListo) return;
                form.dataset.sevListo = '1';

                const lista = form.querySelector('[data-sev-lista]');
                const enviar = form.querySelector('[data-sev-enviar]');
                const textoBoton = enviar.textContent;
                let items = []; // { archivo, url, preparando, progreso, error }
                let subiendo = false;

                function pintar() {
                    lista.innerHTML = '';
                    lista.hidden = items.length === 0;

                    items.forEach(function (it) {
                        const caja = document.createElement('div');
                        caja.className = 'sev-item' + (it.error ? ' con-error' : '');
                        const t = tipo(it.archivo);

                        if (t === 'foto' && it.url) {
                            const img = document.createElement('img');
                            img.src = it.url; img.alt = it.archivo.name;
                            caja.appendChild(img);
                        } else if (t === 'video' && it.url) {
                            const v = document.createElement('video');
                            v.src = it.url; v.muted = true; v.playsInline = true; v.preload = 'metadata';
                            caja.appendChild(v);
                            const et = document.createElement('span');
                            et.className = 'sev-tipo'; et.textContent = '▶';
                            et.style.cssText = 'color:#fff; font-size:22px; text-shadow:0 1px 4px rgba(0,0,0,.5)';
                            caja.appendChild(et);
                        } else {
                            const et = document.createElement('span');
                            et.className = 'sev-tipo';
                            et.textContent = it.preparando ? 'Preparando…' : (it.archivo.name.split('.').pop() || 'archivo').toUpperCase();
                            caja.appendChild(et);
                        }

                        if (it.error || it.progreso != null) {
                            const est = document.createElement('span');
                            est.className = 'sev-estado';
                            est.textContent = it.error ? 'No se subió' : (it.progreso >= 100 ? 'Guardando…' : it.progreso + '%');
                            if (it.error) est.title = it.error;
                            caja.appendChild(est);
                            if (!it.error) {
                                const b = document.createElement('span');
                                b.className = 'sev-barra'; b.style.width = (it.progreso || 0) + '%';
                                caja.appendChild(b);
                            }
                        }

                        if (!subiendo) {
                            const q = document.createElement('button');
                            q.type = 'button'; q.className = 'sev-quitar'; q.textContent = '×';
                            q.setAttribute('aria-label', 'Quitar ' + it.archivo.name);
                            q.addEventListener('click', function () {
                                if (it.url) URL.revokeObjectURL(it.url);
                                items = items.filter(x => x !== it);
                                pintar();
                            });
                            caja.appendChild(q);
                        }

                        lista.appendChild(caja);
                    });

                    const listos = items.filter(it => !it.preparando).length;
                    enviar.disabled = subiendo || listos === 0 || items.some(it => it.preparando);
                    enviar.textContent = subiendo ? 'Subiendo…' : (listos > 1 ? 'Subir ' + listos + ' archivos' : textoBoton);
                }

                async function sumar(archivos) {
                    for (const original of Array.from(archivos || [])) {
                        if (original.size > MAX_MB * 1024 * 1024) {
                            window.showToast && window.showToast(original.name + ' pesa más de ' + MAX_MB + ' MB.', 'err');
                            continue;
                        }
                        if (items.some(it => it.original === original || (it.original?.name === original.name && it.original?.size === original.size))) continue;

                        const it = { original, archivo: original, url: null, preparando: false, progreso: null, error: null };
                        items.push(it);

                        if (/\.(heic|heif)$/i.test(original.name) || /image\/hei[cf]/.test(original.type)) {
                            it.preparando = true; pintar();
                            try { it.archivo = await window.ObsFotos.preparar(original); } catch (e) {}
                            it.preparando = false;
                        }
                        const t = tipo(it.archivo);
                        if ((t === 'foto' && !/\.(heic|heif)$/i.test(it.archivo.name)) || t === 'video') it.url = URL.createObjectURL(it.archivo);
                    }
                    pintar();
                }

                form.querySelectorAll('[data-sev-input]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        sumar(input.files);
                        input.value = '';
                    });
                });

                function subirUno(it) {
                    return new Promise(function (ok) {
                        const datos = new FormData();
                        form.querySelectorAll('input[type=hidden], select, input[type=checkbox]:checked').forEach(function (el) {
                            if (el.name) datos.append(el.name, el.value);
                        });
                        datos.append('archivos[]', it.archivo, it.archivo.name);

                        const xhr = new XMLHttpRequest();
                        xhr.open('POST', form.action);
                        xhr.setRequestHeader('Accept', 'application/json');
                        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                        if (csrf) xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                        xhr.upload.onprogress = function (e) {
                            if (e.lengthComputable) { it.progreso = Math.round(e.loaded / e.total * 100); pintar(); }
                        };
                        xhr.onload = function () {
                            if (xhr.status >= 200 && xhr.status < 300) return ok(true);
                            let msj = 'No se pudo subir.';
                            try {
                                const j = JSON.parse(xhr.responseText);
                                msj = (j.errors && Object.values(j.errors)[0]?.[0]) || j.message || msj;
                            } catch (e) {}
                            if (xhr.status === 413) msj = 'El archivo es demasiado grande para el servidor.';
                            if (xhr.status === 419) msj = 'La sesión expiró. Recarga la página e inténtalo de nuevo.';
                            it.error = msj; it.progreso = null;
                            ok(false);
                        };
                        xhr.onerror = function () { it.error = 'Sin conexión. Revisa tu internet e inténtalo de nuevo.'; it.progreso = null; ok(false); };
                        it.error = null; it.progreso = 0; pintar();
                        xhr.send(datos);
                    });
                }

                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (subiendo || !items.length) return;
                    subiendo = true; pintar();

                    let bien = 0;
                    for (const it of items.slice()) {
                        if (await subirUno(it)) {
                            bien++;
                            if (it.url) URL.revokeObjectURL(it.url);
                            items = items.filter(x => x !== it);
                        }
                        pintar();
                    }
                    subiendo = false; pintar();

                    if (!items.length) {
                        try { sessionStorage.setItem('sev-aviso', 'Se agregaron ' + bien + ' archivo(s) de evidencia.'); } catch (e) {}
                        const ancla = form.dataset.ancla || '';
                        if (ancla && location.hash !== ancla) location.hash = ancla;
                        location.reload();
                    } else {
                        const primero = items.find(it => it.error)?.error || 'Algunos archivos no se subieron.';
                        window.showToast && window.showToast((bien ? bien + ' se subieron. ' : '') + primero + ' Los que faltan siguen en la lista: vuelve a tocar «Subir».', 'err');
                    }
                });

                // Arrastrar archivos a la caja (computadora).
                ['dragenter', 'dragover'].forEach(ev => form.addEventListener(ev, e => { e.preventDefault(); }));
                form.addEventListener('drop', function (e) {
                    e.preventDefault();
                    if (e.dataTransfer?.files?.length) sumar(e.dataTransfer.files);
                });

                pintar();
            }

            function todos() { document.querySelectorAll('form[data-sev]').forEach(equipar); }
            document.addEventListener('DOMContentLoaded', todos);
            document.addEventListener('obs:vivo', todos);
        })();
        </script>
    @endpush
@endonce
