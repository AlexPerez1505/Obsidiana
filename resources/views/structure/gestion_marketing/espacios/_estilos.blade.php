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
</style>
@endpush
@endonce
