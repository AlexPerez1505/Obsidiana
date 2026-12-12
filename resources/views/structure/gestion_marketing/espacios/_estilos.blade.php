@once
@push('head')
<style>
    /* Espacios de trabajo de Marketing. Sobrio: color sólido por espacio, sin degradados. */
    .es-tabs { display:flex; gap:4px; border-bottom:1px solid var(--border); margin:0 0 18px; overflow-x:auto; }
    .es-tab { display:inline-flex; align-items:center; gap:6px; padding:10px 14px; border-bottom:2px solid transparent; color:var(--muted); font-weight:600; font-size:14px; text-decoration:none; white-space:nowrap; margin-bottom:-1px; }
    .es-tab:hover { color:var(--text); }
    .es-tab.is-on { color:var(--primary); border-bottom-color:var(--primary); }
    .es-tab b { font-size:11px; padding:1px 7px; border-radius:999px; background:var(--primary-soft); color:var(--primary); }
    .es-tab b.is-alerta { background:#fee2e2; color:#b91c1c; }

    .es-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:16px; }
    .es-card { display:flex; flex-direction:column; border:1px solid var(--border); border-radius:14px; overflow:hidden; background:var(--surface); text-decoration:none; color:inherit; transition:box-shadow .15s, transform .15s; }
    .es-card:hover { box-shadow:0 8px 22px rgba(15,23,42,.08); transform:translateY(-1px); }
    .es-card-top { padding:16px 18px 14px; color:#fff; min-height:92px; position:relative; }
    .es-card-top h3 { margin:0; font-size:19px; font-weight:700; line-height:1.2; }
    .es-card-top p { margin:4px 0 0; font-size:13px; opacity:.9; }
    .es-card-av { position:absolute; right:16px; bottom:-22px; }
    .es-card-body { padding:16px 18px; flex:1; display:flex; flex-direction:column; gap:6px; font-size:13px; }
    .es-card-body .es-vacio { color:var(--muted); }
    .es-card-foot { padding:10px 18px; border-top:1px solid var(--border); font-size:12px; color:var(--muted); display:flex; justify-content:space-between; }
    .es-prox { display:flex; justify-content:space-between; gap:8px; }
    .es-prox span:first-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .es-prox span:last-child { color:var(--muted); white-space:nowrap; }

    .es-av { width:32px; height:32px; border-radius:50%; display:inline-grid; place-items:center; background:var(--primary-soft); color:var(--primary); font-size:12px; font-weight:700; overflow:hidden; flex:0 0 auto; border:2px solid var(--surface); }
    .es-av img { width:100%; height:100%; object-fit:cover; }
    .es-av--lg { width:44px; height:44px; font-size:15px; }

    .es-chip { display:inline-flex; align-items:center; gap:5px; padding:2px 9px; border-radius:999px; font-size:12px; font-weight:600; white-space:nowrap; }
    .es-chip::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .es-chip--asignada { background:#f1f5f9; color:#475569; }
    .es-chip--en_curso { background:#dbeafe; color:#1d4ed8; }
    .es-chip--entregada { background:#ede9fe; color:#6d28d9; }
    .es-chip--devuelta { background:#ffedd5; color:#c2410c; }
    .es-chip--aprobada { background:#dcfce7; color:#15803d; }
    .es-chip--tarde { background:#fee2e2; color:#b91c1c; }

    .es-banda { border-radius:14px; padding:22px 24px; color:#fff; margin-bottom:16px; display:flex; align-items:flex-end; justify-content:space-between; gap:16px; min-height:120px; }
    .es-banda h2 { margin:0; font-size:28px; font-weight:800; letter-spacing:-.02em; }
    .es-banda p { margin:6px 0 0; opacity:.92; max-width:640px; }
    .es-banda .btn { background:rgba(255,255,255,.18); border-color:rgba(255,255,255,.35); color:#fff; }

    .es-dos { display:grid; grid-template-columns:240px minmax(0,1fr); gap:18px; align-items:start; }
    .es-dos--der { grid-template-columns:minmax(0,1fr) 340px; }
    @media (max-width: 900px) { .es-dos, .es-dos--der { grid-template-columns:1fr; } }

    .es-box { border:1px solid var(--border); border-radius:12px; background:var(--surface); padding:14px 16px; }
    .es-box + .es-box { margin-top:14px; }
    .es-box h4 { margin:0 0 10px; font-size:14px; }
    .es-muted { color:var(--muted); font-size:13px; }

    .es-post { border:1px solid var(--border); border-radius:12px; background:var(--surface); margin-bottom:12px; }
    .es-post-cab { display:flex; gap:10px; align-items:center; padding:14px 16px 6px; }
    .es-post-cab b { display:block; font-size:14px; }
    .es-post-cab small { color:var(--muted); font-size:12px; }
    .es-post-txt { padding:4px 16px 12px; white-space:pre-line; font-size:14px; line-height:1.55; }
    .es-post-link { display:flex; gap:12px; align-items:center; padding:12px 16px; text-decoration:none; color:inherit; }
    .es-post-link:hover { background:var(--surface-2); border-radius:12px; }
    .es-ico { width:38px; height:38px; border-radius:50%; display:grid; place-items:center; color:#fff; flex:0 0 auto; }
    .es-ico svg { width:18px; height:18px; }
    .es-coms { border-top:1px solid var(--border); padding:10px 16px; display:flex; flex-direction:column; gap:10px; }
    .es-com { display:flex; gap:10px; font-size:13px; }
    .es-com b { font-size:13px; }
    .es-com small { color:var(--muted); margin-left:6px; }
    .es-com p { margin:2px 0 0; white-space:pre-line; }
    .es-com-form { display:flex; gap:8px; align-items:center; }
    .es-com-form input { flex:1; }

    .es-mod { margin-bottom:22px; }
    .es-mod-cab { display:flex; align-items:center; gap:8px; border-bottom:1px solid var(--border); padding:6px 0 8px; margin-bottom:6px; }
    .es-mod-cab h3 { margin:0; font-size:20px; font-weight:700; flex:1; }
    .es-item { display:flex; align-items:center; gap:12px; padding:10px 8px; border-radius:10px; text-decoration:none; color:inherit; }
    .es-item:hover { background:var(--surface-2); }
    .es-item-t { flex:1; min-width:0; }
    .es-item-t b { display:block; font-size:14px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .es-item-t small { color:var(--muted); font-size:12px; }
    .es-item-r { text-align:right; font-size:12px; color:var(--muted); white-space:nowrap; }

    .es-icon-btn { width:30px; height:30px; display:inline-grid; place-items:center; border:1px solid var(--border); border-radius:8px; background:var(--surface); color:var(--muted); cursor:pointer; }
    .es-icon-btn:hover { color:var(--text); }
    .es-icon-btn svg { width:15px; height:15px; }

    .es-lista-gente { display:flex; flex-direction:column; }
    .es-persona { display:flex; align-items:center; gap:10px; padding:9px 4px; border-bottom:1px solid var(--border); font-size:14px; }
    .es-persona:last-child { border-bottom:0; }
    .es-persona small { color:var(--muted); display:block; font-size:12px; }

    .es-pick { max-height:260px; overflow:auto; border:1px solid var(--border); border-radius:10px; padding:4px; }
    .es-pick label { display:flex; align-items:center; gap:8px; padding:6px 8px; border-radius:8px; font-size:13px; cursor:pointer; }
    .es-pick label:hover { background:var(--surface-2); }
    .es-pick-buscar { width:100%; margin-bottom:6px; }
    .es-pick label[hidden] { display:none; }

    .es-colores { display:flex; gap:8px; flex-wrap:wrap; }
    .es-colores label { width:28px; height:28px; border-radius:50%; cursor:pointer; position:relative; }
    .es-colores input { position:absolute; opacity:0; }
    .es-colores input:checked + i { position:absolute; inset:-4px; border:2px solid var(--text); border-radius:50%; }

    .es-tabla { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
    .es-tabla th, .es-tabla td { padding:8px 10px; border-bottom:1px solid var(--border); text-align:left; vertical-align:middle; }
    .es-tabla th { font-size:12px; color:var(--muted); font-weight:600; white-space:nowrap; max-width:160px; overflow:hidden; text-overflow:ellipsis; }
    .es-tabla td a { text-decoration:none; }
    .es-scroll { overflow-x:auto; border:1px solid var(--border); border-radius:12px; background:var(--surface); }
    .es-scroll .es-tabla th:first-child, .es-scroll .es-tabla td:first-child { position:sticky; left:0; background:var(--surface); z-index:1; min-width:200px; }

    .es-adj { display:flex; flex-wrap:wrap; gap:8px; margin:6px 0; }
    .es-adj a, .es-adj span.es-adj-i { display:flex; align-items:center; gap:8px; border:1px solid var(--border); border-radius:10px; padding:6px 10px 6px 6px; text-decoration:none; color:inherit; font-size:13px; max-width:280px; background:var(--surface); }
    .es-adj img { width:40px; height:40px; border-radius:6px; object-fit:cover; }
    .es-adj .es-adj-ext { width:40px; height:40px; border-radius:6px; display:grid; place-items:center; background:var(--primary-soft); color:var(--primary); font-size:11px; font-weight:700; text-transform:uppercase; flex:0 0 auto; }
    .es-adj b { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:180px; font-weight:600; }
    .es-adj small { color:var(--muted); font-size:11px; }

    .es-cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); border:1px solid var(--border); border-radius:12px; overflow:hidden; background:var(--surface); }
    .es-cal-h { padding:8px; font-size:12px; font-weight:600; color:var(--muted); border-bottom:1px solid var(--border); text-align:center; }
    .es-cal-d { min-height:104px; padding:6px; border-right:1px solid var(--border); border-bottom:1px solid var(--border); display:flex; flex-direction:column; gap:4px; }
    .es-cal-d:nth-child(7n) { border-right:0; }
    .es-cal-d.is-fuera { background:var(--surface-2); }
    .es-cal-d.is-fuera .es-cal-n { opacity:.45; }
    .es-cal-n { font-size:12px; font-weight:600; }
    .es-cal-d.is-hoy .es-cal-n { background:var(--primary); color:#fff; border-radius:999px; padding:1px 7px; align-self:flex-start; }
    .es-cal-ev { display:block; font-size:11.5px; padding:3px 6px; border-radius:6px; color:#fff; text-decoration:none; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    .es-form { max-width:860px; }
    .es-form .es-campo { margin-bottom:14px; }
    .es-form label.es-l { display:block; font-size:13px; font-weight:600; margin-bottom:6px; }
    .es-form input[type=text], .es-form input[type=url], .es-form input[type=date], .es-form input[type=time], .es-form select, .es-form textarea { width:100%; }
    .es-fila { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:12px; }
    .es-checks { display:flex; flex-wrap:wrap; gap:6px 14px; font-size:13px; }
    .es-checks label { display:inline-flex; gap:6px; align-items:center; }
    .es-acciones { display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap; }
    .es-vacio-g { text-align:center; padding:40px 16px; color:var(--muted); border:1px dashed var(--border); border-radius:12px; }
    .es-vacio-g b { display:block; color:var(--text); font-size:15px; margin-bottom:4px; }

    dialog.es-dlg { border:0; border-radius:16px; padding:0; width:min(620px, 94vw); box-shadow:0 24px 60px rgba(15,23,42,.25); background:var(--surface); color:var(--text); }
    dialog.es-dlg::backdrop { background:rgba(15,23,42,.45); }
    .es-dlg form { padding:22px 24px; }
    .es-dlg h3 { margin:0 0 14px; font-size:19px; }

    /* ---------- Portadas con ilustración (como las clases del aula) ---------- */
    .es-card { position:relative; }
    .es-card-top { display:block; text-decoration:none; overflow:hidden; background-size:cover; background-position:center; }
    .es-card-top h3, .es-card-top p { position:relative; z-index:1; max-width:78%; }
    .es-card-top h3 { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .es-ilus { position:absolute; right:-6px; bottom:-4px; width:58%; max-width:220px; height:auto; color:#fff; opacity:.38; pointer-events:none; }
    .es-banda { position:relative; overflow:hidden; background-size:cover; background-position:center; min-height:180px; }
    .es-banda > div { position:relative; z-index:1; }
    .es-banda .es-ilus { width:46%; max-width:380px; right:12px; bottom:-6px; opacity:.42; }
    .es-banda.has-foto::before, .es-card-top.has-foto::before { content:""; position:absolute; inset:0; background:rgba(15,23,42,.38); }
    .es-banda-info { position:absolute; right:14px; bottom:14px; z-index:2; width:34px; height:34px; border-radius:50%; border:0; background:rgba(255,255,255,.22); color:#fff; display:grid; place-items:center; cursor:pointer; }
    .es-banda-info:hover { background:rgba(255,255,255,.34); }
    .es-banda-info svg { width:18px; height:18px; }
    .es-card-foot { align-items:center; gap:6px; }
    .es-card-foot .es-card-ic { display:flex; gap:2px; margin-left:auto; }
    .es-card-ic a { width:32px; height:32px; border-radius:50%; display:grid; place-items:center; color:var(--muted); }
    .es-card-ic a:hover { background:var(--surface-2); color:var(--text); }
    .es-card-ic svg { width:18px; height:18px; }
    .es-card-body a.es-prox { text-decoration:none; color:inherit; }
    .es-card-body a.es-prox:hover span:first-child { text-decoration:underline; }
    .es-card-body h5 { margin:0 0 2px; font-size:12px; color:var(--muted); font-weight:600; }

    .es-temas { display:grid; grid-template-columns:repeat(auto-fill, minmax(96px,1fr)); gap:8px; }
    .es-temas label { position:relative; border-radius:10px; height:56px; overflow:hidden; cursor:pointer; color:#fff; font-size:11px; font-weight:600; padding:6px 8px; display:flex; align-items:flex-start; }
    .es-temas label .es-ilus { width:80%; opacity:.5; }
    .es-temas input { position:absolute; opacity:0; }
    .es-temas input:checked ~ i { position:absolute; inset:0; border:3px solid var(--text); border-radius:10px; }

    .es-proxima { display:flex; align-items:center; gap:14px; border:1px solid var(--border); border-radius:12px; background:var(--surface); padding:12px 16px; margin-bottom:16px; flex-wrap:wrap; }
    .es-proxima b { font-size:14px; }
    .es-proxima .es-proxima-l { display:flex; gap:8px; flex-wrap:wrap; flex:1; }
    .es-proxima .es-proxima-l a { display:inline-flex; align-items:center; gap:6px; font-size:13px; padding:4px 10px; border-radius:999px; background:var(--surface-2); text-decoration:none; color:inherit; }
    .es-proxima .es-proxima-l a i { width:8px; height:8px; border-radius:50%; flex:0 0 auto; }

    /* ---------- Sub-pestañas tipo «Asignado / Sin entregar / Hecho» ---------- */
    .es-sub { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:14px; }
    .es-seg { display:inline-flex; border:1px solid var(--border); border-radius:999px; padding:3px; background:var(--surface); }
    .es-seg a { padding:6px 14px; border-radius:999px; font-size:13px; font-weight:600; color:var(--muted); text-decoration:none; white-space:nowrap; }
    .es-seg a.is-on { background:var(--primary-soft); color:var(--primary); }

    /* ---------- Grupos plegables ---------- */
    details.es-grupo { border-bottom:1px solid var(--border); padding:4px 0; }
    details.es-grupo > summary { list-style:none; display:flex; align-items:center; gap:10px; cursor:pointer; padding:10px 4px; font-size:17px; font-weight:600; }
    details.es-grupo > summary::-webkit-details-marker { display:none; }
    details.es-grupo > summary .es-n { margin-left:auto; font-size:13px; color:var(--primary); font-weight:600; }
    details.es-grupo > summary::after { content:""; width:8px; height:8px; border-right:2px solid var(--muted); border-bottom:2px solid var(--muted); transform:rotate(45deg); margin:0 6px 4px 4px; transition:transform .15s; }
    details.es-grupo[open] > summary::after { transform:rotate(-135deg); margin-bottom:-2px; }
    details.es-grupo .es-grupo-v { color:var(--muted); font-size:13px; padding:0 4px 12px; }

    /* Módulos plegables y elementos que se abren (como el trabajo de clase). */
    details.es-mod > summary { list-style:none; cursor:pointer; }
    details.es-mod > summary::-webkit-details-marker { display:none; }
    details.es-it { border-radius:10px; }
    details.es-it > summary { list-style:none; cursor:pointer; }
    details.es-it > summary::-webkit-details-marker { display:none; }
    details.es-it[open] { background:var(--surface-2); box-shadow:inset 0 0 0 1px var(--border); margin:4px 0; }
    details.es-it[open] > summary.es-item:hover { background:transparent; }
    .es-it-cuerpo { padding:0 16px 14px 58px; font-size:13px; }
    .es-it-cuerpo .es-it-meta { display:flex; justify-content:space-between; gap:10px; color:var(--muted); font-size:12px; margin-bottom:8px; flex-wrap:wrap; }
    .es-it-cuerpo p { margin:0 0 8px; white-space:pre-line; }
    .es-it-cuerpo .es-it-pie { border-top:1px solid var(--border); margin-top:10px; padding-top:10px; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }

    .es-barra { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:18px; }
    .es-barra .es-der { margin-left:auto; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    details.es-menu { position:relative; }
    details.es-menu > summary { list-style:none; }
    details.es-menu > summary::-webkit-details-marker { display:none; }
    .es-menu-l { position:absolute; top:calc(100% + 6px); left:0; z-index:30; min-width:230px; background:var(--surface); border:1px solid var(--border); border-radius:12px; box-shadow:0 14px 34px rgba(15,23,42,.16); padding:6px; display:flex; flex-direction:column; }
    .es-menu-l a, .es-menu-l button { display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:8px; font-size:14px; color:var(--text); text-decoration:none; background:none; border:0; text-align:left; cursor:pointer; }
    .es-menu-l a:hover, .es-menu-l button:hover { background:var(--surface-2); }
    .es-menu-l svg { width:18px; height:18px; color:var(--muted); }
    .es-menu-l hr { border:0; border-top:1px solid var(--border); margin:4px 0; }

    .es-estado-pub { display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; white-space:nowrap; }
    .es-estado-pub--borrador { background:#f1f5f9; color:#475569; }
    .es-nota { font-weight:700; color:var(--text); font-size:14px; }
    .es-nota small { color:var(--muted); font-weight:500; font-size:12px; }
    .es-tarde { color:#b91c1c; font-size:12px; font-weight:600; }
    .es-chip--respondida { background:#dcfce7; color:#15803d; }

    .es-codigo { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:22px; font-weight:700; letter-spacing:.06em; color:var(--primary); }

    /* Calendario por semana */
    .es-sem { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); border:1px solid var(--border); border-radius:12px; overflow:hidden; background:var(--surface); min-height:420px; }
    .es-sem-d { border-right:1px solid var(--border); display:flex; flex-direction:column; min-width:0; }
    .es-sem-d:last-child { border-right:0; }
    .es-sem-h { text-align:center; padding:10px 4px 8px; }
    .es-sem-h small { display:block; font-size:11px; color:var(--muted); text-transform:lowercase; }
    .es-sem-h b { display:inline-grid; place-items:center; width:34px; height:34px; border-radius:50%; font-size:20px; font-weight:500; margin-top:2px; }
    .es-sem-d.is-hoy .es-sem-h b { background:var(--primary); color:#fff; }
    .es-sem-d.is-hoy .es-sem-h small { color:var(--primary); font-weight:700; }
    .es-sem-evs { padding:4px 6px 10px; display:flex; flex-direction:column; gap:6px; }
    .es-sem-ev { display:block; border-radius:8px; padding:7px 8px; color:#fff; text-decoration:none; font-size:12px; line-height:1.3; }
    .es-sem-ev b { display:block; font-size:12.5px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .es-sem-ev span { opacity:.9; }
    @media (max-width: 760px) { .es-sem { grid-template-columns:1fr; } .es-sem-d { border-right:0; border-bottom:1px solid var(--border); } }

    /* Carpeta de archivos */
    .es-arch { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px,1fr)); gap:12px; }
    .es-arch-i { border:1px solid var(--border); border-radius:12px; overflow:hidden; background:var(--surface); display:flex; flex-direction:column; }
    .es-arch-i[hidden] { display:none; }
    .es-arch-vista { aspect-ratio:16/10; background:var(--surface-2); display:grid; place-items:center; text-decoration:none; color:var(--primary); font-weight:800; font-size:18px; text-transform:uppercase; overflow:hidden; }
    .es-arch-vista img { width:100%; height:100%; object-fit:cover; }
    .es-arch-txt { padding:8px 10px 10px; font-size:12px; display:flex; flex-direction:column; gap:2px; min-width:0; }
    .es-arch-txt b { font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .es-arch-txt a { color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; text-decoration:none; }
    .es-arch-txt a:hover { color:var(--primary); }

    /* Respuestas de una pregunta */
    .es-opc { display:flex; flex-direction:column; gap:8px; }
    .es-opc label { display:flex; gap:10px; align-items:center; border:1px solid var(--border); border-radius:10px; padding:10px 12px; cursor:pointer; font-size:14px; }
    .es-opc label:has(input:checked) { border-color:var(--primary); background:var(--primary-soft); }
    .es-res-barra { height:8px; border-radius:999px; background:var(--surface-2); overflow:hidden; margin-top:4px; }
    .es-res-barra i { display:block; height:100%; background:var(--primary); border-radius:999px; }

    .es-persona-acc { margin-left:auto; display:flex; gap:6px; align-items:center; }
    .es-gente-cab { display:flex; align-items:center; gap:10px; border-bottom:2px solid var(--primary); padding:6px 0 10px; margin:6px 0 4px; }
    .es-gente-cab h3 { margin:0; font-size:22px; font-weight:600; color:var(--primary); flex:1; }
    .es-gente-cab span { font-size:13px; color:var(--primary); font-weight:600; }
</style>
@endpush
@endonce
