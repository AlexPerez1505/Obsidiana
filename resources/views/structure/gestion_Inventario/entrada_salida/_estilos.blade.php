@push('head')
    <style>
        /* ===================== Pasos =====================
           El formulario pedía todo de golpe en una sola columna larguísima.
           Partido en pasos cabe en una pantalla de teléfono y se ve el
           avance. */
        .pasos { display:flex; gap:6px; margin-bottom:20px; overflow-x:auto;
                 scrollbar-width:none; -ms-overflow-style:none; padding-bottom:2px; }
        .pasos::-webkit-scrollbar { height:0; }
        .paso-chip { display:flex; align-items:center; gap:8px; padding:8px 13px;
                     border:1px solid var(--border); border-radius:9px; background:var(--surface);
                     color:var(--muted); font-size:13px; font-weight:500; white-space:nowrap;
                     cursor:pointer; flex:0 0 auto;
                     transition:border-color .16s ease, color .16s ease, background .16s ease; }
        .paso-chip .n { display:inline-flex; align-items:center; justify-content:center;
                        width:20px; height:20px; border-radius:50%; background:var(--surface-2);
                        color:var(--muted); font-size:11.5px; font-weight:700; flex:0 0 20px; }
        .paso-chip[data-estado="actual"] { border-color:var(--primary); color:var(--text); }
        .paso-chip[data-estado="actual"] .n { background:var(--primary); color:#fff; }
        /* Un paso ya completado se queda iluminado en azul aunque te regreses. */
        .paso-chip[data-estado="listo"] { border-color:var(--primary); color:var(--text);
                                          background:var(--primary-soft); }
        .paso-chip[data-estado="listo"] .n { background:var(--primary); color:#fff; }
        /* Ya lo viste pero le falta algo: se avisa aquí, no hasta el final. */
        .paso-chip[data-estado="falta"] { border-color:var(--danger); color:var(--text); }
        .paso-chip[data-estado="falta"] .n { background:var(--danger); color:#fff; }
        @media (max-width:640px) { .paso-chip .txt { display:none; } .paso-chip { padding:8px 10px; } }

        /* Lo que falta en este paso, dicho en el paso mismo. */
        .paso-faltan { margin:0 0 16px; padding:12px 14px; border:1px solid var(--danger);
                       border-radius:10px; background:var(--danger-soft); color:var(--danger);
                       font-size:13.5px; }
        .paso-faltan b { display:block; margin-bottom:4px; }
        .paso-faltan ul { margin:0; padding-left:18px; }
        .paso-faltan li { margin-top:2px; }

        /* Al volver del servidor con error: los archivos hay que re-adjuntarlos. */
        .aviso-archivos { margin:0 0 18px; padding:13px 15px; border:1px solid var(--warn, #d97706);
                          border-radius:10px; background:var(--warn-soft, rgba(217,119,6,.1));
                          font-size:13.5px; line-height:1.5; }

        .paso { display:none; }
        .paso[data-activo] { display:block; }

        .paso-nav { display:flex; align-items:center; gap:10px; margin-top:18px; }
        .paso-nav .cuenta { margin-right:auto; color:var(--muted); font-size:13px; }
        @media (max-width:640px) {
            .paso-nav { flex-wrap:wrap; }
            .paso-nav .cuenta { width:100%; margin:0 0 4px; }
            .paso-nav .btn { flex:1; justify-content:center; }
        }

        /* Campos cortos en rejilla: el formulario dejó de ser una columna
           interminable sin dejar de apilarse en el teléfono. */
        .rgrid-campos { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));
                        gap:0 16px; }
        @media (max-width:560px) { .rgrid-campos { grid-template-columns:1fr; } }

        /* Ofrecer generar las series: es una salida, no un campo más. */
        .generar-series { display:flex; align-items:center; gap:14px; margin-top:16px;
                          padding:13px 15px; border:1px solid var(--border); border-radius:10px;
                          background:var(--surface-2); flex-wrap:wrap; }
        .generar-series .txt { flex:1; min-width:180px; font-size:13.5px; line-height:1.45; }
        .generar-series .txt b { display:block; }
        .generar-series .txt span { color:var(--muted); font-size:12.5px; }
        .generar-series .btn { flex:0 0 auto; }
        .generar-series .btn[hidden] { display:none; }

        /* Precio ya registrado: se lee como dato, no como campo por llenar. */
        .precio-caja { display:flex; align-items:center; gap:10px; padding:8px 12px;
                       border:1px solid var(--border); border-radius:7px; background:var(--surface-2); }
        .precio-caja .v { flex:1; font-size:15px; font-weight:600; font-variant-numeric:tabular-nums; }
        .precio-caja .btn { padding:5px 11px; font-size:12.5px; }

        /* ===================== Nuevo o usado ===================== */
        .opciones { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; }
        .opcion { position:relative; display:flex; gap:12px; padding:15px;
                  border:1px solid var(--border); border-radius:11px; background:var(--surface);
                  cursor:pointer; transition:border-color .16s ease, background .16s ease; }
        .opcion:hover { border-color:var(--muted); }
        .opcion input { position:absolute; opacity:0; pointer-events:none; }
        .opcion .ico { display:flex; align-items:center; justify-content:center;
                       width:38px; height:38px; border-radius:10px; flex:0 0 38px;
                       background:var(--surface-2); color:var(--muted); }
        .opcion .ico svg { width:19px; height:19px; }
        .opcion .t { display:block; font-weight:600; font-size:14.5px; }
        .opcion .d { display:block; margin-top:3px; color:var(--muted); font-size:12.5px; line-height:1.45; }
        .opcion:has(input:checked) { border-color:var(--primary); background:var(--primary-soft); }
        .opcion:has(input:checked) .ico { background:var(--primary); color:#fff; }

        /* ===================== Subir archivos ===================== */
        .soltar { display:flex; flex-direction:column; align-items:center; justify-content:center;
                  gap:8px; padding:26px 18px; border:1.5px dashed var(--border); border-radius:12px;
                  background:var(--surface-2); color:var(--muted); text-align:center;
                  cursor:pointer; transition:border-color .16s ease, background .16s ease; }
        .soltar:hover, .soltar.encima { border-color:var(--primary); background:var(--primary-soft); }
        .soltar .ico svg { width:26px; height:26px; }
        .soltar .t { color:var(--text); font-weight:600; font-size:14px; }
        .soltar .d { font-size:12.5px; }
        .soltar input[type=file] { display:none; }
        .soltar.lleno { border-style:solid; }

        .miniaturas { display:grid; grid-template-columns:repeat(auto-fill, minmax(96px, 1fr));
                      gap:10px; margin-top:12px; }
        .mini { position:relative; aspect-ratio:1; border-radius:10px; overflow:hidden;
                border:1px solid var(--border); background:var(--surface-2); }
        .mini img, .mini video { width:100%; height:100%; object-fit:cover; display:block; }
        .mini .quitar { position:absolute; top:5px; right:5px; width:24px; height:24px;
                        display:flex; align-items:center; justify-content:center;
                        border:0; border-radius:50%; background:rgba(15,23,42,.72); color:#fff;
                        font-size:14px; line-height:1; cursor:pointer; }
        .mini .quitar:hover { background:var(--danger); }

        /* ===================== Checklist ===================== */
        .chk-grupo + .chk-grupo { margin-top:20px; }
        .chk-grupo > h4 { margin:0 0 10px; font-size:11px; font-weight:800; letter-spacing:.07em;
                          text-transform:uppercase; color:var(--muted); }
        .chk-punto { display:flex; align-items:center; gap:12px; padding:11px 0;
                     border-bottom:1px solid var(--border); }
        .chk-punto:last-child { border-bottom:none; }
        .chk-punto .txt { flex:1; min-width:0; font-size:14px; line-height:1.4; }
        .chk-punto .nota { display:none; width:100%; margin-top:8px; }
        .chk-punto.con-nota { flex-wrap:wrap; }
        .chk-punto.con-nota .nota { display:block; }

        /* Sí / No / No aplica: tres botones, no tres radios sueltos. */
        .tri { display:inline-flex; flex:0 0 auto; border:1px solid var(--border);
               border-radius:8px; overflow:hidden; background:var(--surface); }
        .tri label { display:inline-flex; align-items:center; justify-content:center;
                     margin:0; padding:6px 11px; font-size:12.5px; font-weight:600;
                     color:var(--muted); cursor:pointer; border-left:1px solid var(--border);
                     transition:background .14s ease, color .14s ease; }
        .tri label:first-of-type { border-left:0; }
        .tri input { position:absolute; opacity:0; pointer-events:none; }
        .tri label:hover { background:var(--surface-2); }
        .tri input:checked + span { color:#fff; }
        .tri label:has(input[value="si"]:checked) { background:var(--green); color:#fff; }
        .tri label:has(input[value="no"]:checked) { background:var(--danger); color:#fff; }
        .tri label:has(input[value="na"]:checked) { background:var(--muted); color:#fff; }
        @media (max-width:520px) {
            .chk-punto { flex-wrap:wrap; }
            .chk-punto .txt { flex:1 0 100%; }
        }

        /* ===================== Una pieza, una evidencia =====================
           Un bloque por cada pieza que llegó: su serie, sus fotos y su
           video. No hay evidencia "del lote". */
        .pieza-card { border:1px solid var(--border); border-radius:12px; background:var(--surface);
                      padding:16px 18px; margin-bottom:14px; }
        .pieza-card:last-child { margin-bottom:0; }
        .pieza-head { display:flex; align-items:center; gap:10px; margin-bottom:12px; }
        .pieza-num { font-size:14px; font-weight:700; }
        .pieza-estado { margin-left:auto; font-size:12px; font-weight:600; padding:3px 10px;
                        border-radius:999px; background:var(--danger-soft); color:var(--danger); }
        .pieza-estado.listo { background:var(--primary-soft); color:var(--primary); }

        .pieza-serie { width:100%; padding:10px 12px; margin-bottom:12px; border:1px solid var(--border);
                       border-radius:9px; background:var(--surface); color:var(--text);
                       font-family:inherit; font-size:14px; }
        .pieza-serie:focus { border-color:var(--primary); outline:none; }

        .pieza-medios { display:grid; grid-template-columns:1fr 1fr; gap:14px; align-items:start; }
        .soltar--chico { padding:16px 14px; gap:4px; }
        .soltar--chico .ico svg { width:20px; height:20px; }
        .soltar--chico .t { font-size:13px; }
        .soltar--chico .d { font-size:11.5px; }
        .pieza-card .miniaturas { grid-template-columns:repeat(auto-fill, minmax(70px, 1fr)); margin-top:8px; }
        .pieza-progreso { margin-top:8px; }

        @media (max-width:640px) {
            .pieza-medios { grid-template-columns:1fr; }
        }

        /* ===================== Firma ===================== */
        /* Se traza sobre blanco aunque el sistema esté en oscuro: es tal
           cual lo que después se guarda como imagen. */
        .signature-box { width:100%; height:170px; border:1px solid var(--border);
                         border-radius:10px; background:#fff; touch-action:none; display:block; }

        .barra-progreso { height:8px; border-radius:6px; background:var(--surface-2); overflow:hidden; }
        .barra-progreso > span { display:block; height:100%; width:0; background:var(--primary);
                                 transition:width .15s ease; }

        /* Resumen de cierre */
        .resumen { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:1px;
                   background:var(--border); border:1px solid var(--border); border-radius:11px;
                   overflow:hidden; }
        .resumen > div { padding:13px 15px; background:var(--surface); }
        .resumen .e { display:block; color:var(--muted); font-size:11px; font-weight:700;
                      letter-spacing:.06em; text-transform:uppercase; }
        .resumen .v { display:block; margin-top:3px; font-size:15px; font-weight:600; }

        /* Fechas opcionales con botón para dejarlas vacías */
        .fecha-limpiable { display:flex; align-items:center; gap:6px; }
        .fecha-limpiable input { flex:1; min-width:0; }
        .fecha-limpiar { flex:0 0 34px; height:34px; border:1px solid var(--border); border-radius:8px;
                         background:var(--surface); color:var(--muted); font-size:18px; line-height:1; cursor:pointer; }
        .fecha-limpiar:hover { color:var(--danger); border-color:var(--danger); }

        /* Checklist armado por la IA y puntos agregados a mano */
        .chk-origen { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin:10px 0 4px;
                      padding:10px 13px; border:1px solid var(--border); border-radius:10px;
                      background:var(--surface-2); color:var(--muted); font-size:13px; }
        .chk-origen .link { margin-left:auto; background:none; border:0; padding:0; cursor:pointer; font-size:13px; }
        [data-chk-lista].cargando { opacity:.5; pointer-events:none; }
        .chk-punto.manual .txt { font-style:italic; }
        .chk-quitar { margin-left:6px; border:0; background:none; color:var(--muted); font-size:16px;
                      line-height:1; cursor:pointer; padding:0 2px; }
        .chk-quitar:hover { color:var(--danger); }
        .chk-agregar { margin-top:18px; padding-top:14px; border-top:1px dashed var(--border); }
        .chk-agregar h4 { margin:0 0 8px; }
        .chk-agregar-fila { display:flex; gap:8px; flex-wrap:wrap; }
        .chk-agregar-fila input { flex:2 1 240px; min-width:0; }
        .chk-agregar-fila select { flex:1 1 200px; min-width:0; }

        /* Fotos que se están subiendo, o que el navegador no puede dibujar */
        .mini .mini-ext { display:flex; align-items:center; justify-content:center; width:100%; height:100%;
                          background:var(--surface-2); color:var(--muted); font-size:12px; font-weight:700; }
        .mini .mini-estado { position:absolute; left:0; right:0; bottom:0; padding:3px 0; text-align:center;
                             background:rgba(0,0,0,.55); color:#fff; font-size:11px; font-weight:600; }
        .mini.subiendo img { opacity:.6; }
        .mini.con-error { outline:2px solid var(--danger); }

        /* ===== Paneles compactos del registro de entrada ===== */
        .entrada-panel {
            position:relative;
            overflow:hidden;
            border-color:#294b76;
            border-left:3px solid #1683f7;
            border-radius:10px;
            background:linear-gradient(135deg,#0a1c34 0%,#0d2748 100%);
            box-shadow:0 8px 22px rgba(0,0,0,.12);
        }
        .entrada-panel::before {
            content:"";
            position:absolute;
            inset:0;
            pointer-events:none;
            background:radial-gradient(circle at 96% 8%, rgba(22,131,247,.12), transparent 26%);
        }
        .entrada-panel > * { position:relative; z-index:1; }
        .entrada-panel-head {
            display:flex;
            align-items:flex-start;
            gap:10px;
            margin:0 0 14px;
        }
        .entrada-panel-head .section-title { color:#f4f8ff; }
        .entrada-panel-head .campo-nota { color:#9db9d8; }
        .entrada-panel-icon {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:30px;
            height:30px;
            flex:0 0 30px;
            border-radius:9px;
            background:rgba(22,131,247,.24);
            color:#77bdff;
        }
        .entrada-panel-icon svg { width:17px; height:17px; }
        .entrada-panel-chevron {
            margin-left:auto;
            color:#b6cbe4;
            font-size:22px;
            line-height:25px;
        }
        .entrada-panel--condicion .opciones { gap:12px; }
        .entrada-panel .opcion {
            border-color:#315b8b;
            background:rgba(5,20,40,.55);
        }
        .entrada-panel .opcion:hover { border-color:#5c9bd2; }
        .entrada-panel .opcion:has(input:checked) {
            border-color:#1683f7;
            background:linear-gradient(135deg,rgba(0,104,224,.62),rgba(8,45,87,.72));
            box-shadow:0 0 0 1px rgba(22,131,247,.55), 0 7px 18px rgba(0,95,190,.18);
        }
        .entrada-panel .opcion .ico {
            background:#123a67;
            color:#a8cfff;
        }
        .entrada-panel .opcion:has(input:checked) .ico {
            background:#1683f7;
            color:#fff;
        }
        .entrada-panel .opcion .t { color:#f7fbff; }
        .entrada-panel .opcion .d { color:#a6c0dd; }
        .entrada-panel--llego .rgrid-campos { gap:0 16px; }
        .entrada-panel--llego label { color:#d9e7f7; }
        .entrada-panel--llego input,
        .entrada-panel--llego select,
        .entrada-panel--llego textarea {
            border-color:#315b8b;
            background:rgba(5,20,40,.55);
            color:#edf6ff;
        }
        .entrada-panel--llego input::placeholder,
        .entrada-panel--llego textarea::placeholder { color:#8faac7; }
        .entrada-description-panel {
            margin-top:18px;
            padding:12px 14px 14px;
            border:1px solid #294b76;
            border-radius:9px;
            background:rgba(5,20,40,.32);
        }
        .entrada-panel-head--small { margin-bottom:8px; }
        .entrada-description-grid {
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:0 18px;
        }
        .entrada-description-grid .form-group { min-width:0; }

        :root[data-theme="light"] .entrada-panel {
            border-color:#b9d0e8;
            border-left-color:#1683f7;
            background:linear-gradient(135deg,#eef6ff 0%,#e5f0fb 100%);
            box-shadow:0 8px 22px rgba(30,64,100,.08);
        }
        :root[data-theme="light"] .entrada-panel::before { background:radial-gradient(circle at 96% 8%,rgba(22,131,247,.09),transparent 26%); }
        :root[data-theme="light"] .entrada-panel-head .section-title { color:#172b47; }
        :root[data-theme="light"] .entrada-panel-head .campo-nota { color:#607a98; }
        :root[data-theme="light"] .entrada-panel-chevron { color:#5d7897; }
        :root[data-theme="light"] .entrada-panel .opcion { border-color:#b8cde2; background:#f8fbff; }
        :root[data-theme="light"] .entrada-panel .opcion:has(input:checked) {
            border-color:#1683f7;
            background:linear-gradient(135deg,#d9edff,#eff8ff);
            box-shadow:0 0 0 1px rgba(22,131,247,.3), 0 7px 18px rgba(0,95,190,.1);
        }
        :root[data-theme="light"] .entrada-panel .opcion .t { color:#172b47; }
        :root[data-theme="light"] .entrada-panel .opcion .d { color:#647b95; }
        :root[data-theme="light"] .entrada-panel--llego label { color:#334e6d; }
        :root[data-theme="light"] .entrada-panel--llego input,
        :root[data-theme="light"] .entrada-panel--llego select,
        :root[data-theme="light"] .entrada-panel--llego textarea { border-color:#b8cde2; background:#fff; color:#172b47; }
        :root[data-theme="light"] .entrada-panel--llego input::placeholder,
        :root[data-theme="light"] .entrada-panel--llego textarea::placeholder { color:#8295aa; }
        :root[data-theme="light"] .entrada-description-panel { border-color:#c6d8ea; background:rgba(255,255,255,.62); }

        @media (max-width:640px) {
            .entrada-description-grid { grid-template-columns:1fr; }
        }

        /* Cabecera y pasos con el estilo compacto de Nueva entrada */
        .entrada-form-hero {
            display:flex;
            align-items:center;
            gap:10px;
            margin:0 0 12px;
            padding:0 2px;
        }
        .entrada-form-hero-icon {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:38px;
            height:38px;
            flex:0 0 38px;
            border:1px solid #1683f7;
            border-radius:10px;
            background:#0d315c;
            color:#69b8ff;
        }
        .entrada-form-hero-icon svg { width:22px; height:22px; }
        .entrada-form-hero h1 {
            margin:0;
            color:#f7fbff;
            font-size:22px;
            line-height:1.05;
            letter-spacing:-.02em;
        }
        .entrada-form-hero p {
            margin:3px 0 0;
            color:#a9c1dd;
            font-size:12px;
        }
        .pasos {
            position:relative;
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
            gap:0;
            align-items:center;
            margin:0 0 18px;
            padding:0 10px;
            overflow:visible;
        }
        .pasos::before {
            content:"";
            position:absolute;
            top:50%;
            left:10%;
            right:10%;
            height:1px;
            background:#49739f;
            transform:translateY(-50%);
        }
        .paso-chip {
            position:relative;
            z-index:1;
            justify-content:center;
            min-width:0;
            margin:0 5px;
            padding:5px 14px;
            border:1px solid #315b8b;
            border-radius:999px;
            background:#102746;
            color:#c5d6ea;
            font-size:12px;
            line-height:1.2;
        }
        .paso-chip .n {
            width:22px;
            height:22px;
            flex-basis:22px;
            background:#284a72;
            color:#e4f0ff;
            font-size:12px;
        }
        .paso-chip[data-estado="actual"] {
            border-color:#1683f7;
            background:linear-gradient(135deg,#082e59,#0d4f91);
            color:#fff;
            box-shadow:0 0 0 1px rgba(22,131,247,.3);
        }
        .paso-chip[data-estado="actual"] .n { background:#1683f7; color:#fff; }
        .paso-chip[data-estado="listo"] { background:#12345c; color:#fff; }
        .paso-chip[data-estado="falta"] { border-color:#f87171; background:#422036; color:#fff; }

        :root[data-theme="light"] .entrada-form-hero-icon { background:#e6f3ff; color:#0879df; }
        :root[data-theme="light"] .entrada-form-hero h1 { color:#172b47; }
        :root[data-theme="light"] .entrada-form-hero p { color:#607a98; }
        :root[data-theme="light"] .pasos::before { background:#a7bfd8; }
        :root[data-theme="light"] .paso-chip { border-color:#b8cde2; background:#f2f7fc; color:#48627f; }
        :root[data-theme="light"] .paso-chip .n { background:#d7e6f5; color:#365371; }
        :root[data-theme="light"] .paso-chip[data-estado="actual"] { border-color:#1683f7; background:#e3f2ff; color:#1269b3; }
        :root[data-theme="light"] .paso-chip[data-estado="actual"] .n { background:#1683f7; color:#fff; }
        :root[data-theme="light"] .paso-chip[data-estado="listo"] { border-color:#1683f7; background:#eaf5ff; color:#1269b3; }

        @media (max-width:640px) {
            .entrada-form-hero h1 { font-size:20px; }
            .pasos { grid-template-columns:repeat(auto-fit,minmax(120px,1fr)); padding:0; }
            .paso-chip { margin:0 2px; padding:5px 8px; gap:5px; }
            .paso-chip .txt { display:inline; overflow:hidden; text-overflow:ellipsis; }
        }

        /* =====================================================================
           Paso 2: piezas y evidencia. Plano, con los tokens del panel (sirve
           igual en claro y oscuro): una tarjeta por pieza, atajos a un toque
           y el avance siempre a la vista.
           ===================================================================== */
        .p2 { display:flex; flex-direction:column; gap:16px; }
        .p2-cab { display:flex; align-items:center; gap:20px; flex-wrap:wrap; }
        .p2-cab-txt { flex:1; min-width:220px; }
        .p2-cab h2 { margin:0; color:var(--text); font-size:22px; font-weight:700; letter-spacing:-.02em; }
        .p2-cab p { margin:4px 0 0; color:var(--muted); font-size:14px; }
        .p2-avance { display:flex; flex-direction:column; gap:7px; min-width:200px; }
        .p2-avance-n { color:var(--muted); font-size:13px; font-weight:600; text-align:right; }
        .p2-avance-n b { color:var(--text); font-variant-numeric:tabular-nums; }
        .p2-barra { position:relative; height:8px; overflow:hidden; border-radius:999px; background:var(--border); }
        .p2-barra > span { position:absolute; inset:0 auto 0 0; width:0; border-radius:inherit; background:var(--primary); transition:width .35s cubic-bezier(.2,.8,.2,1); }
        .p2-barra.completa > span { background:var(--green); }

        .p2-grid { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:20px; align-items:start; }
        .p2-main { display:flex; flex-direction:column; gap:12px; min-width:0; }

        /* Atajos */
        .p2-atajos { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .p2-atajo { display:flex; align-items:center; gap:12px; min-width:0; padding:12px 14px; border:1px solid var(--border); border-radius:14px;
                    background:var(--surface); color:var(--text); font:inherit; text-align:left; cursor:pointer;
                    transition:border-color .15s ease, background .15s ease; }
        .p2-atajo:hover { border-color:var(--primary); }
        .p2-atajo:focus-within, .p2-atajo:focus-visible { outline:2px solid var(--primary); outline-offset:1px; }
        .p2-atajo:has(input:checked) { border-color:var(--primary); background:var(--primary-soft); }
        .p2-atajo:disabled { opacity:.6; cursor:wait; }
        .p2-atajo-txt { display:flex; flex-direction:column; gap:1px; min-width:0; }
        .p2-atajo-txt b { overflow:hidden; font-size:13.5px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
        .p2-atajo-txt small { overflow:hidden; color:var(--muted); font-size:12px; text-overflow:ellipsis; white-space:nowrap; }
        .p2-atajo-ico { display:grid; place-items:center; flex:0 0 auto; width:36px; height:36px; border-radius:10px; background:var(--primary-soft); color:var(--primary); }
        .p2-atajo-ico svg { width:18px; height:18px; }
        /* Interruptor */
        .p2-sw { position:relative; flex:0 0 auto; width:40px; height:24px; }
        .p2-sw input { position:absolute; inset:0; margin:0; opacity:0; cursor:pointer; }
        .p2-sw i { position:absolute; inset:0; border-radius:999px; background:var(--border); transition:background .18s ease; pointer-events:none; }
        .p2-sw i::after { content:""; position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%; background:#fff;
                          box-shadow:0 1px 3px rgba(0,0,0,.25); transition:transform .2s cubic-bezier(.2,.8,.2,1); }
        .p2-sw input:checked + i { background:var(--primary); }
        .p2-sw input:checked + i::after { transform:translateX(16px); }

        .p2-compartida { padding:14px; border:1px solid var(--primary); border-radius:14px; background:var(--primary-soft); }
        .p2-compartida[hidden] { display:none; }
        .p2-compartida .soltar { background:var(--surface); }

        /* Tarjeta de pieza */
        .p2-piezas { display:flex; flex-direction:column; gap:12px; min-width:0; }
        .p2 .pieza-card { margin:0; padding:16px; border:1px solid var(--border); border-radius:16px; background:var(--surface);
                          transition:border-color .2s ease; }
        .p2 .pieza-card:has(.pieza-estado.listo) { border-color:color-mix(in srgb, var(--green) 45%, var(--border)); }
        .p2 .pieza-head { display:flex; align-items:center; gap:10px; margin:0 0 14px; }
        .p2 .pieza-num { color:var(--text); font-size:15px; font-weight:700; }
        .p2 .pieza-estado { margin-left:auto; padding:4px 10px; border-radius:999px; background:color-mix(in srgb, var(--danger) 12%, transparent);
                            color:var(--danger); font-size:12px; font-weight:700; white-space:nowrap; }
        .p2 .pieza-estado.listo { background:var(--green-soft); color:var(--green); }
        .p2 .pieza-quitar { display:none; place-items:center; width:32px; height:32px; padding:0; border:0; border-radius:10px;
                            background:none; color:var(--muted); cursor:pointer; }
        .p2 .pieza-quitar:hover { background:color-mix(in srgb, var(--danger) 12%, transparent); color:var(--danger); }
        .p2 .pieza-quitar svg { width:17px; height:17px; }
        .p2 .pieza-card:last-child:not(:only-child) .pieza-quitar { display:grid; }

        .p2 .pieza-body { display:flex; flex-direction:column; gap:14px; }
        .pieza-campo { display:flex; flex-direction:column; gap:6px; }
        .pieza-campo > span { color:var(--muted); font-size:12.5px; font-weight:600; }
        .p2 .pieza-serie { width:100%; height:44px; margin:0; padding:0 14px; border:1px solid var(--border); border-radius:12px;
                           background:var(--surface); color:var(--text); font-family:ui-monospace,Consolas,monospace; font-size:15px;
                           box-sizing:border-box; transition:border-color .15s, box-shadow .15s; }
        .p2 .pieza-serie:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); outline:none; }
        .p2 .pieza-serie::placeholder { color:var(--muted); opacity:.7; font-family:inherit; }

        .p2 .pieza-medios { display:flex; gap:10px; align-items:flex-start; }
        .p2 .pieza-fotos { display:flex; flex-wrap:wrap; gap:10px; flex:0 1 auto; min-width:0; }
        .p2 .pieza-fotos[hidden] { display:none; }
        .p2 .pieza-fotos .miniaturas { display:contents; }
        .p2 .pieza-fotos .mini { width:96px; height:96px; flex:0 0 96px; border-radius:12px; }
        .p2 .pieza-tile { width:96px; height:96px; flex:0 0 96px; padding:8px; gap:3px; border-radius:12px; box-sizing:border-box; }
        .p2 .pieza-tile .ico svg { width:22px; height:22px; color:var(--primary); }
        .p2 .pieza-tile .t { font-size:12.5px; }
        .p2 .pieza-tile .d { font-size:11px; }
        .p2 .pieza-tile.completo { display:none; } /* ya tiene las 3 fotos */
        .p2 .pieza-tile.lleno:not(.pieza-tile--video) { border-style:dashed; background:var(--surface-2); }
        .p2 .pieza-video { flex:0 0 96px; }
        .p2 .pieza-tile--video .ico svg { color:var(--muted); }
        .p2 .pieza-tile--video.lleno { display:flex; border-color:var(--green); background:var(--green-soft); }
        .p2 .pieza-tile--video.lleno .ico svg { color:var(--green); }

        .p2-agregar { display:flex; align-items:center; justify-content:center; gap:8px; height:52px; border:1.5px dashed var(--border);
                      border-radius:16px; background:none; color:var(--primary); font:inherit; font-size:14px; font-weight:700; cursor:pointer;
                      transition:border-color .15s ease, background .15s ease; }
        .p2-agregar:hover { border-color:var(--primary); background:var(--primary-soft); }
        .p2-agregar svg { width:18px; height:18px; }
        .p2-nota { margin:0; color:var(--muted); font-size:12.5px; text-align:center; }

        /* Foto del modelo */
        .p2-lado { position:sticky; top:16px; min-width:0; }
        .p2-catalogo { padding:16px; border:1px solid var(--border); border-radius:16px; background:var(--surface); }
        .p2-catalogo-cab { display:flex; align-items:center; justify-content:space-between; gap:8px; color:var(--text); font-size:14.5px; }
        .p2-opcional { padding:2px 8px; border-radius:999px; background:var(--surface-2); color:var(--muted); font-size:11px; font-weight:700; }
        .p2-catalogo-d { margin:4px 0 12px; color:var(--muted); font-size:12.5px; line-height:1.45; }
        .p2-catalogo-foto { position:relative; overflow:hidden; border:1px solid var(--border); border-radius:12px; background:var(--surface-2); }
        .p2-catalogo-foto[hidden] { display:none; }
        .p2-catalogo-foto img { display:block; width:100%; height:180px; object-fit:contain; }
        .p2-catalogo-acc { display:flex; gap:6px; padding:8px; border-top:1px solid var(--border); background:var(--surface); }
        .p2-catalogo-acc button { flex:1; height:34px; border:1px solid var(--border); border-radius:10px; background:var(--surface);
                                  color:var(--text); font:inherit; font-size:13px; font-weight:600; cursor:pointer; }
        .p2-catalogo-acc button:hover { border-color:var(--primary); color:var(--primary); }
        .p2-catalogo-acc button[data-catalogo-eliminar]:hover { border-color:var(--danger); color:var(--danger); }
        .p2-catalogo-acc button[hidden] { display:none; }
        .p2-catalogo-foto:not([hidden]) ~ .p2-catalogo-elegir { display:none; }
        .p2-catalogo-elegir { padding:22px 14px; }
        .p2-catalogo-elegir .ico svg { color:var(--primary); }
        .p2-oculto { display:none; }
        .p2-catalogo-nota { display:block; margin-top:8px; color:var(--muted); font-size:12px; line-height:1.4; }

        @media (max-width:900px) {
            .p2-grid { grid-template-columns:1fr; }
            .p2-lado { position:static; }
        }
        @media (max-width:640px) {
            .p2-cab h2 { font-size:19px; }
            .p2-avance { width:100%; }
            .p2-avance-n { text-align:left; }
            .p2-atajos { grid-template-columns:1fr; }
            .p2 .pieza-card { padding:14px; }
            .p2 .pieza-fotos .mini, .p2 .pieza-tile { width:84px; height:84px; flex-basis:84px; }
            .p2 .pieza-video { flex-basis:84px; }
        }
        @media (prefers-reduced-motion:reduce) { .p2-barra > span, .p2-sw i, .p2-sw i::after { transition:none; } }

        /* ===================== Paso 3: firma ===================== */
        section[data-paso="firma"][data-activo] { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(260px,.8fr); gap:16px; align-items:start; }
        section[data-paso="firma"] > .entrada-firma-banner { grid-column:1 / -1; }
        section[data-paso="firma"] > .card { margin:0 !important; }
        .entrada-firma-banner { display:flex; align-items:center; gap:14px; }
        .entrada-firma-banner-icon { display:none; }
        .entrada-firma-kicker { display:block; color:var(--primary); font-size:12px; font-weight:700; letter-spacing:.06em; }
        .entrada-firma-banner h2 { margin:2px 0 0; color:var(--text); font-size:22px; font-weight:700; letter-spacing:-.02em; }
        .entrada-firma-banner p { margin:4px 0 0; color:var(--muted); font-size:14px; }
        section[data-paso="firma"] .entrada-firma-panel,
        section[data-paso="firma"] .entrada-firma-resumen { padding:18px; border:1px solid var(--border); border-radius:16px; background:var(--surface); box-shadow:none; }
        section[data-paso="firma"] .entrada-firma-panel { grid-column:1; grid-row:2; }
        section[data-paso="firma"] .entrada-firma-resumen { grid-column:2; grid-row:2; }
        section[data-paso="firma"] .signature-box { height:260px; border:1.5px dashed var(--border); border-radius:14px; background:#fff; }
        section[data-paso="firma"] .resumen { display:grid; grid-template-columns:1fr; gap:0; background:transparent; border:0; border-radius:0; }
        section[data-paso="firma"] .resumen > div { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 0;
                                                    border-bottom:1px solid var(--border); background:transparent; }
        section[data-paso="firma"] .resumen > div:last-child { border-bottom:0; }
        section[data-paso="firma"] .resumen .e { color:var(--muted); font-size:13px; font-weight:500; letter-spacing:0; text-transform:none; }
        section[data-paso="firma"] .resumen .v { margin:0; color:var(--text); font-size:13.5px; font-weight:700; text-align:right; }
        section[data-paso="firma"] .firma-accion { display:inline-flex; align-items:center; gap:7px; min-height:36px; padding:8px 13px; }
        section[data-paso="firma"] .firma-accion svg { width:17px; height:17px; }
        @media (max-width:900px) {
            section[data-paso="firma"][data-activo] { grid-template-columns:1fr; }
            section[data-paso="firma"] .entrada-firma-panel,
            section[data-paso="firma"] .entrada-firma-resumen { grid-column:1; grid-row:auto; }
        }
        @media (max-width:640px) { section[data-paso="firma"] .signature-box { height:220px; } }
    </style>
@endpush
