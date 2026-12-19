<style>
    /* ===================== Resumen ===================== */
    .cb-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
                gap:12px; margin-bottom:18px; }
    .cb-stat { padding:14px 16px; border:1px solid var(--border); border-radius:12px; background:var(--surface); }
    .cb-stat .k { display:block; color:var(--muted); font-size:12px; }
    .cb-stat b { display:block; margin-top:3px; font-size:20px; font-weight:700; letter-spacing:-.02em; }
    .cb-stat b.ok { color:var(--green); }
    .cb-stat b.pend { color:var(--accent); }
    .cb-stat .barra { margin-top:8px; height:5px; border-radius:3px; background:var(--surface-2); overflow:hidden; }
    .cb-stat .barra span { display:block; height:100%; background:var(--green); }

    .cb-grid { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(0,1fr); gap:18px; align-items:start; }
    @media (max-width:1000px) { .cb-grid { grid-template-columns:1fr; } }

    .cb-head { display:flex; align-items:center; gap:10px; flex-wrap:wrap;
               padding-bottom:12px; margin-bottom:6px; border-bottom:1px solid var(--border); }
    .cb-head h3 { margin:0; font-size:15px; font-weight:600; }
    .cb-head-acc { margin-left:auto; display:flex; gap:8px; flex-wrap:wrap; }

    /* ===================== Filas ===================== */
    .cb-fila { display:flex; align-items:center; gap:12px; padding:11px 0; }
    .cb-fila + .cb-fila { border-top:1px solid var(--border); }
    .cb-fila-txt { flex:1; min-width:0; }
    .cb-fila-txt .t { font-size:13.5px; font-weight:600; color:var(--text);
                      overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .cb-fila-txt .s { margin-top:1px; color:var(--muted); font-size:12px;
                      overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .cb-fila-monto { flex:0 0 auto; font-size:14px; font-weight:700; white-space:nowrap; }
    .cb-fila-monto.ok { color:var(--green); }
    .cb-fila-acc { flex:0 0 auto; display:flex; align-items:center; gap:3px; }

    .cb-chip { flex:0 0 auto; padding:2px 9px; border-radius:999px;
               font-size:11.5px; font-weight:600; white-space:nowrap; }
    .cb-chip.es-pagado { background:var(--green-soft); color:var(--green); }
    .cb-chip.es-parcial { background:var(--accent-soft); color:var(--accent); }
    .cb-chip.es-vencido { background:var(--danger-soft); color:var(--danger); }
    .cb-chip.es-pendiente { background:var(--surface-2); color:var(--muted); }

    /* IVA solo a una mensualidad. */
    .cb-iva-btn { height:28px; padding:0 10px; border-radius:999px; border:1px solid color-mix(in srgb, var(--primary) 45%, var(--border));
                  background:var(--primary-soft); color:var(--primary); font:inherit; font-size:11.5px; font-weight:800; cursor:pointer; vertical-align:middle;
                  transition:background .15s, color .15s; }
    .cb-iva-btn:hover { background:var(--primary); color:#fff; }
    .cb-iva-btn.quitar { border-color:var(--border); background:var(--surface); color:var(--muted); }
    .cb-iva-btn.quitar:hover { background:var(--danger-soft); border-color:var(--danger); color:var(--danger); }
    .cb-iva-btn:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }

    .cb-mini { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px;
               padding:0; border:0; border-radius:7px; background:none; color:var(--muted);
               cursor:pointer; transition:background .15s, color .15s; }
    .cb-mini svg { width:15px; height:15px; }
    .cb-mini:hover { background:var(--surface-2); color:var(--primary); }
    .cb-mini--ok:hover { color:var(--green); }
    .cb-mini--danger:hover { color:var(--danger); }

    .cb-vacio { margin:18px 0; text-align:center; color:var(--muted); font-size:13px; }

    .cb-alerta { margin-top:14px; padding:11px 13px; border:1px solid var(--border);
                 border-left:3px solid var(--accent); border-radius:9px;
                 background:var(--surface-2); color:var(--muted); font-size:12.5px; }
    .cb-enlace { border:0; background:none; padding:0; color:var(--primary);
                 font-family:inherit; font-size:12.5px; font-weight:600; cursor:pointer; }
    .cb-enlace:hover { text-decoration:underline; }

    .cb-mov { padding:9px 0; }
    .cb-mov + .cb-mov { border-top:1px solid var(--border); }
    .cb-mov .t { font-size:13px; color:var(--text); }
    .cb-mov .s { margin-top:1px; color:var(--muted); font-size:11.5px; }

    /* ===================== Modales ===================== */
    .cb-modal { padding:0; border:0; background:transparent; max-width:none; max-height:none; }
    .cb-modal::backdrop { background:rgba(2,6,23,.5); backdrop-filter:blur(2px); -webkit-backdrop-filter:blur(2px); }
    .cb-modal-box { display:flex; flex-direction:column; width:min(520px, calc(100vw - 28px));
                    max-height:min(88vh, 760px); background:var(--surface);
                    border:1px solid var(--border); border-radius:14px; overflow:hidden;
                    box-shadow:0 24px 60px rgba(17,24,39,.22); }
    [data-theme="dark"] .cb-modal-box { box-shadow:0 24px 60px rgba(0,0,0,.55); }

    .cb-modal-head { display:flex; align-items:center; gap:12px; padding:17px 20px;
                     border-bottom:1px solid var(--border); }
    .cb-modal-head h3 { margin:0; font-size:17px; font-weight:600; }
    .cb-x { margin-left:auto; display:inline-flex; align-items:center; justify-content:center;
            width:32px; height:32px; padding:0; border:0; border-radius:8px; background:none;
            color:var(--muted); cursor:pointer; }
    .cb-x svg { width:17px; height:17px; }
    .cb-x:hover { background:var(--surface-2); color:var(--text); }

    .cb-modal-body { position:relative; flex:1; min-height:0; overflow-y:auto; padding:20px; }
    /* Ya subieron un pago: aprobarlo en vez de capturarlo otra vez */
    .cb-dup { margin:0 0 16px; padding:12px 14px; border:1px solid color-mix(in srgb, #f59e0b 45%, var(--border)); border-radius:12px;
              background:color-mix(in srgb, #f59e0b 9%, var(--surface, #fff)); }
    .cb-dup-t { font-weight:700; font-size:14px; }
    .cb-dup p { margin:2px 0 10px; color:var(--muted); font-size:13px; }
    .cb-dup-fila { display:flex; align-items:center; justify-content:space-between; gap:8px 12px; flex-wrap:wrap;
                   padding:8px 10px; margin-bottom:6px; border-radius:9px; background:var(--surface, #fff); font-size:13px; }
    .cb-dup-fila.is-igual { outline:2px solid #f59e0b; }
    .cb-dup-nip { display:flex; gap:6px; align-items:center; }

    /* IVA agregado a mensualidades de una venta sin IVA */
    .cb-iva { display:inline-block; margin-left:6px; padding:1px 8px; border-radius:999px; font-size:11.5px; font-weight:600;
              background:var(--primary-soft, rgba(0,122,255,.12)); color:var(--primary); vertical-align:middle; }
    .cb-nota-iva { margin-top:12px; padding:10px 12px; border-radius:10px; background:var(--primary-soft, rgba(0,122,255,.10)); font-size:13px; }
    .cb-iva-intro { margin:0 0 12px; font-size:13.5px; color:var(--muted); line-height:1.5; }
    .cb-iva-intro b { color:var(--text); }
    .cb-iva-lista { display:flex; flex-direction:column; gap:6px; }
    .cb-modal-body .cb-iva-fila { display:grid; grid-template-columns:auto 1fr auto auto; align-items:center; gap:10px; margin:0;
                   padding:10px 12px; border:1px solid var(--border); border-radius:10px; cursor:pointer; color:var(--text); font-size:14px; }
    .cb-iva-fila input { width:16px; height:16px; margin:0; }
    .cb-iva-nom small { display:block; color:var(--muted); font-size:12px; }
    .cb-iva-mas { color:var(--primary); font-weight:600; }
    .cb-iva-nuevo { font-weight:700; min-width:90px; text-align:right; }
    .cb-iva-total { display:flex; justify-content:space-between; margin-top:12px; padding-top:10px; border-top:1px solid var(--border); font-size:14px; }
    @media (max-width:520px) { .cb-modal-body .cb-iva-fila { grid-template-columns:auto 1fr auto; } .cb-iva-nuevo { display:none; } }
    .cb-dup-nip[hidden], .cb-dup [hidden] { display:none !important; }
    .cb-modal, .cb-modal-box { color:var(--text); }
    .cb-dup-nip input { width:130px; padding:7px 10px; border:1px solid var(--border); border-radius:8px; background:var(--surface, #fff); color:var(--text); }
    .cb-dup .cb-dup-aviso { color:#b45309; font-weight:600; margin:8px 0 4px; }
    .cb-modal-body .cb-dup-check { display:flex; align-items:center; gap:8px; margin:8px 0 0; color:var(--text); font-size:13px; cursor:pointer; }
    .cb-dup-check input { width:16px; height:16px; margin:0; }
    .cb-modal-body label { display:block; margin-bottom:6px; color:var(--muted); font-size:13px; }
    .cb-modal-body input[type="text"],
    .cb-modal-body input[type="date"],
    .cb-modal-body input[type="number"],
    .cb-modal-body select { width:100%; padding:10px 12px; border:1px solid var(--border);
                            border-radius:9px; background:var(--surface); color:var(--text);
                            font-family:inherit; font-size:14px; outline:none; }
    .cb-modal-body input:focus, .cb-modal-body select:focus { border-color:var(--primary); }
    .cb-mt { margin-top:14px; }
    .cb-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .cb-nota { margin:5px 0 0; color:var(--muted); font-size:11.5px; }
    .cb-explica { margin:0; color:var(--muted); font-size:13px; line-height:1.55; }
    .cb-explica b { color:var(--text); }

    .cb-file { position:absolute; left:0; top:0; width:1px; height:1px; opacity:0; pointer-events:none; overflow:hidden; }
    .cb-drop { display:flex !important; flex-direction:column; align-items:center; gap:4px;
               padding:20px; border:1.5px dashed var(--border); border-radius:11px;
               background:var(--surface-2); cursor:pointer; text-align:center;
               transition:border-color .15s, background .15s; }
    .cb-drop:hover, .cb-drop.is-encima { border-color:var(--primary); background:var(--primary-soft); }
    .cb-drop svg { width:22px; height:22px; color:var(--muted); }
    .cb-drop span { font-size:13px; font-weight:600; color:var(--text); overflow-wrap:anywhere; }
    .cb-drop small { color:var(--muted); font-size:11.5px; }

    .cb-modal-foot { display:flex; justify-content:flex-end; gap:10px; padding:15px 20px;
                     border-top:1px solid var(--border); background:var(--surface-2); }

    @media (max-width:600px) {
        .cb-2 { grid-template-columns:1fr; }
        .cb-modal-foot { flex-direction:column-reverse; }
        .cb-modal-foot .erp-btn { width:100%; text-align:center; }
        .cb-fila { flex-wrap:wrap; }
        .cb-fila-acc { margin-left:auto; }
    }
    /* Aviso: la suma de los pagos pasa del total de la venta */
    .cb-cuadre { margin-top:12px; padding:10px 12px; border-radius:10px; font-size:13px; line-height:1.45;
                 background:#fdecea; color:#a1261b; border:1px solid #f5c2bc; }
    .cb-modal input.is-invalido { border-color:#d93025 !important; }
    .cb-modal button[type="submit"]:disabled { opacity:.5; cursor:not-allowed; }

    /* Ventana de eliminar pago: opciones automático / manual */
    .cb-opcion { display:flex !important; gap:10px; align-items:flex-start; padding:12px 14px; margin:10px 0 0;
                 border:1px solid var(--border); border-radius:10px; cursor:pointer; font-weight:400 !important; }
    .cb-opcion:has(input:checked) { border-color:var(--accent, #0a6cff); background:var(--surface-2, #f6f8fb); }
    .cb-opcion input { margin-top:3px; }
    .cb-opcion > span > b { display:block; font-size:14px; }
    .cb-opcion small { display:block; color:var(--muted); font-size:12.5px; margin-top:2px; }
    .cb-opcion.is-off { opacity:.5; cursor:not-allowed; }
    .cb-reparto-lista { display:flex; flex-direction:column; gap:2px; margin-top:8px; font-size:12.5px; }

    /* Comprobantes que ya tiene un pago (ventana de editar) */
    .cb-ev-lista { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; margin:8px 0 4px; }
    .cb-ev { position:relative; border:1px solid var(--border); border-radius:10px; overflow:hidden; background:var(--surface); }
    .cb-ev a { display:block; color:inherit; text-decoration:none; }
    .cb-ev img { display:block; width:100%; height:110px; object-fit:cover; background:var(--surface-2, #f4f5f7); }
    .cb-ev .cb-ev-pdf { display:flex; align-items:center; justify-content:center; height:110px; background:var(--surface-2, #f4f5f7); color:var(--muted); font-weight:700; font-size:13px; }
    .cb-ev .cb-ev-nom { padding:6px 8px; font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cb-ev .cb-ev-quitar { position:absolute; top:6px; right:6px; border:0; border-radius:7px; padding:3px 8px; font-size:12px; cursor:pointer;
                           background:rgba(255,255,255,.92); color:var(--danger, #c0392b); box-shadow:0 1px 3px rgba(0,0,0,.15); }
    .cb-ev.is-quitado { opacity:.45; }
    .cb-ev.is-quitado .cb-ev-quitar { color:var(--text); }
    @media (prefers-reduced-motion:reduce) { .cb-mini, .cb-drop { transition:none; } }
</style>
