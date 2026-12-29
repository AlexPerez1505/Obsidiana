{{-- Estilos de Órdenes de servicio técnico: solo tokens del sistema. --}}
<style>
    .st-acciones { display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end; margin-bottom:14px; }
    .st-tabla { width:100%; border-collapse:collapse; font-size:13.5px; }
    .st-tabla th { text-align:left; font-weight:600; color:var(--muted); font-size:12px; padding:10px 12px; border-bottom:1px solid var(--border); white-space:nowrap; }
    .st-tabla td { padding:11px 12px; border-bottom:1px solid var(--border); vertical-align:middle; }
    .st-tabla tr:last-child td { border-bottom:0; }
    .st-tabla tr.st-fila { cursor:pointer; }
    .st-tabla tr.st-fila:hover td { background:var(--primary-soft); }
    .st-folio { font-weight:700; color:var(--primary); white-space:nowrap; text-decoration:none; }
    .st-sub { display:block; font-size:12px; color:var(--muted); }
    .st-filtros { display:grid; grid-template-columns:minmax(220px, 2fr) repeat(5, minmax(120px, 1fr)) auto; gap:8px; margin:14px 0; }
    .st-filtros input, .st-filtros select { width:100%; }
    @media (max-width: 900px) { .st-filtros { grid-template-columns:1fr 1fr; } .st-filtros > :first-child { grid-column:1 / -1; } }

    .st-cab { display:flex; gap:14px; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; }
    .st-cab h2 { margin:0; font-size:20px; }
    .st-estados { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
    .st-siguiente { margin-top:14px; padding:12px 14px; border:1px solid var(--border); border-left:3px solid var(--primary); border-radius:10px; font-size:13.5px; }
    .st-siguiente b { display:block; font-size:12px; color:var(--muted); font-weight:600; margin-bottom:2px; }

    .st-pasos { display:flex; gap:4px; margin:16px 0 0; overflow-x:auto; }
    .st-paso { flex:1; min-width:96px; padding:8px 10px; border-radius:8px; border:1px solid var(--border); font-size:12px; color:var(--muted); text-align:center; white-space:nowrap; }
    .st-paso.is-hecho { color:var(--green); border-color:var(--green); }
    .st-paso.is-actual { color:var(--primary); border-color:var(--primary); background:var(--primary-soft); font-weight:700; }

    .st-datos { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px 18px; }
    .st-dato .k { font-size:12px; color:var(--muted); }
    .st-dato .v { font-size:14px; font-weight:600; overflow-wrap:anywhere; white-space:pre-line; }
    .st-texto { white-space:pre-line; font-size:14px; line-height:1.55; margin:0; }

    .st-fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px, 1fr)); gap:8px; }
    .st-foto { position:relative; border:1px solid var(--border); border-radius:10px; overflow:hidden; background:var(--surface); }
    .st-foto img { display:block; width:100%; height:100px; object-fit:cover; }
    .st-foto-doc { display:flex; align-items:center; justify-content:center; height:100px; font-size:12px; color:var(--muted); padding:6px; text-align:center; overflow-wrap:anywhere; }
    .st-foto-pie { display:flex; align-items:center; justify-content:space-between; gap:4px; padding:4px 6px; font-size:11px; color:var(--muted); }
    .st-foto-pie form { margin:0; }
    .st-foto-pie button { border:0; background:none; color:var(--muted); cursor:pointer; padding:2px; font:inherit; }
    .st-foto-pie button:hover { color:var(--primary); }

    .st-linea { list-style:none; margin:0; padding:0; }
    .st-linea li { position:relative; padding:0 0 14px 18px; font-size:13px; }
    .st-linea li::before { content:""; position:absolute; left:3px; top:6px; width:7px; height:7px; border-radius:50%; background:var(--border); }
    .st-linea li::after { content:""; position:absolute; left:6px; top:15px; bottom:0; width:1px; background:var(--border); }
    .st-linea li:last-child::after { display:none; }
    .st-linea li.is-publico::before { background:var(--primary); }
    .st-linea time { display:block; font-size:11.5px; color:var(--muted); }

    .st-filas-edit { display:grid; gap:8px; }
    .st-fila-edit { display:grid; grid-template-columns:2fr 130px 2fr 34px; gap:8px; align-items:center; }
    .st-fila-edit.ref { grid-template-columns:3fr 90px 34px; }
    .st-quitar { border:1px solid var(--border); background:var(--surface); border-radius:8px; height:34px; cursor:pointer; color:var(--muted); }
    .st-quitar:hover { color:var(--danger); border-color:var(--danger); }
    @media (max-width: 700px) { .st-fila-edit { grid-template-columns:1fr 1fr; } .st-fila-edit > :nth-child(3) { grid-column:1 / -1; } }

    .st-privado { border:1px dashed var(--border); border-radius:10px; padding:12px; }
    .st-etq { display:inline-flex; align-items:center; gap:5px; font-size:11.5px; font-weight:600; color:var(--muted); margin-bottom:6px; }
    .st-dialog { border:1px solid var(--border); border-radius:14px; padding:0; width:min(480px, 94vw); background:var(--surface); color:inherit; }
    .st-dialog::backdrop { background:rgba(15, 23, 42, .35); }
    .st-dialog form { padding:20px; display:grid; gap:12px; }
    .st-dialog h3 { margin:0; font-size:16px; }
    .st-dialog-acc { display:flex; justify-content:flex-end; gap:8px; }
    .st-dialog .st-dialog-in { padding:20px; display:grid; gap:12px; }
    .st-dialog .st-dialog-in input { width:100%; }
    .rc-cto-res { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:10px; padding:10px 12px;
                  border:1px solid var(--border); border-radius:10px; background:var(--surface-2); font-size:13.5px; }
    .rc-cto-res[hidden] { display:none; }
    .st-vacio { padding:22px; text-align:center; color:var(--muted); font-size:13.5px; }
    .st-grid { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:18px; align-items:start; }
    .st-grid > * { min-width:0; }
    @media (max-width: 1100px) { .st-grid { grid-template-columns:minmax(0, 1fr); } }

    /* ===== Celular =====
       Nada se sale de la pantalla: las tablas anchas se deslizan dentro de
       su tarjeta, los botones ocupan el ancho y las listas de órdenes se
       vuelven tarjetas (cada celda con su etiqueta). */
    @media (max-width: 700px) {
        .st-grid { gap:12px; }
        .st-grid .card { padding:14px; }
        .st-grid table { display:block; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
        .st-cab { gap:10px; }
        .st-cab h2 { font-size:18px; }
        .st-cab > :last-child { width:100%; display:grid !important; grid-template-columns:1fr 1fr; gap:8px; }
        .st-cab > :last-child > * { width:100%; justify-content:center; margin:0; }
        .st-pasos { margin-top:12px; scrollbar-width:none; }
        .st-pasos::-webkit-scrollbar { display:none; }
        .st-paso { min-width:auto; flex:0 0 auto; padding:6px 10px; }
        .st-datos { grid-template-columns:1fr 1fr; gap:10px 14px; }
        .st-sec-cab { flex-wrap:wrap; }
        .st-acciones { justify-content:stretch; }
        .st-acciones > * { flex:1 1 auto; justify-content:center; }
        .st-fotos { grid-template-columns:repeat(3, 1fr); }
        .st-foto img, .st-foto-doc { height:90px; }

        .st-tabla--tarjetas, .st-tabla--tarjetas tbody { display:block; }
        .st-tabla--tarjetas thead { display:none; }
        .st-tabla--tarjetas tr { display:grid; grid-template-columns:1fr auto; gap:4px 10px; padding:12px 14px; border-bottom:1px solid var(--border); }
        .st-tabla--tarjetas td { display:block; padding:0; border:0; max-width:none !important; font-size:13px; }
        .st-tabla--tarjetas td[data-k]::before { content:attr(data-k); display:block; font-size:11px; color:var(--muted); font-weight:600; }
        .st-tabla--tarjetas td.st-c-ancho { grid-column:1 / -1; }
        .st-tabla--tarjetas td.st-c-der { text-align:right; }
    }
    .et-opciones { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; }
    .et-opcion { display:flex; align-items:flex-start; gap:10px; padding:12px 14px; border:1px solid var(--border); border-radius:12px; cursor:pointer; background:var(--surface); }
    .et-opcion:has(input:checked) { border-color:var(--primary); background:var(--primary-soft); }
    .et-opcion input { margin-top:3px; }
    .et-opcion b { display:block; font-size:14px; }
    .et-opcion small { display:block; color:var(--muted); font-size:12.5px; margin-top:2px; }
    .st-sec + .st-sec { margin-top:18px; }
    .vl-pad { display:block; width:100%; max-width:520px; border:1px dashed var(--border); border-radius:10px; background:#fff; touch-action:none; }
    [data-dv][hidden] { display:none !important; }
    .st-sec-cab { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; }
    .st-sec-cab h3 { margin:0; font-size:15px; }
    .st-plegado > summary { cursor:pointer; font-size:13px; font-weight:600; color:var(--primary); width:max-content; max-width:100%; }
    .st-plegado[open] > summary { margin-bottom:12px; }
</style>
