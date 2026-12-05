@extends('layouts.dashboard')
@section('title', $user->name)
@section('page-title', $user->name)
@section('page-sub', $user->email)

@php
    $avatarColors = [
        'A' => ['#e6ffe6', '#15803d'], 'B' => ['#e6f0ff', '#007aff'],
        'C' => ['#fff3e8', '#f97316'], 'D' => ['#f3e8ff', '#9333ea'],
        'E' => ['#ffebeb', '#ff4a4a'], 'F' => ['#e6fff7', '#0d9488'],
        'G' => ['#fff3e8', '#fb923c'], 'H' => ['#e6f0ff', '#4da3ff'],
        'I' => ['#fef9c3', '#ca8a04'], 'J' => ['#e6ffe6', '#22c55e'],
        'K' => ['#fce7f3', '#db2777'], 'L' => ['#e0f2fe', '#0284c7'],
        'M' => ['#f5f3ff', '#7c3aed'], 'N' => ['#ecfdf5', '#059669'],
        'O' => ['#fff7ed', '#ea580c'], 'P' => ['#eff6ff', '#2563eb'],
        'Q' => ['#fdf4ff', '#c026d3'], 'R' => ['#f0fdf4', '#16a34a'],
        'S' => ['#fefce8', '#a16207'], 'T' => ['#f0f9ff', '#0891b2'],
        'U' => ['#fdf2f8', '#db2777'], 'V' => ['#f0fdfa', '#0d9488'],
        'W' => ['#fefcfa', '#d946ef'], 'X' => ['#f8fafc', '#64748b'],
        'Y' => ['#fffbeb', '#d97706'], 'Z' => ['#faf5ff', '#9333ea'],
    ];

    $initials = function ($name) {
        $parts = explode(' ', trim($name));
        $i = '';
        foreach ($parts as $p) {
            if ($p !== '') $i .= strtoupper($p[0]);
            if (strlen($i) >= 2) break;
        }
        return $i ?: '?';
    };

    $firstLetter = strtoupper($user->name[0] ?? 'A');
    $colors = $avatarColors[$firstLetter] ?? ['#e6f0ff', '#007aff'];
    $init = $initials($user->name);

    $statusInfo = function ($u) {
        if ($u->isBanned()) return ['dot' => 'red', 'label' => 'Baneado'];
        if ($u->isPending()) return ['dot' => 'yellow', 'label' => 'Pendiente'];
        return ['dot' => 'green', 'label' => 'Activo'];
    };
    $si = $statusInfo($user);

    $fileIcon = function ($name) {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        if (in_array($ext, ['pdf'])) return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>';
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
        if (in_array($ext, ['doc','docx'])) return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>';
    };

    $fileTypeColor = function ($name) {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === 'pdf') return '#ef4444';
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) return '#0d9488';
        if (in_array($ext, ['doc','docx'])) return '#2563eb';
        return '#64748b';
    };

    // Build calendar for current month
    $now = now();
    $now->locale('es');
    $calendarTitle = $now->translatedFormat('F Y');
    $daysInMonth = $now->daysInMonth;
    $startDay = $now->copy()->startOfMonth()->dayOfWeekIso; // 1=Mon, 7=Sun
    $shiftMap = [];
    foreach ($shiftDates as $s) {
        $day = $s->shift_date->day;
        $shiftMap[$day] = $s->status;
    }

    $dayLabels = ['L','M','M','J','V','S','D'];
@endphp

@push('head')
<style>
    /* =====================================================================
       Credencial Grupo MediBuy: tarjeta colgada de su cinta, con frente
       (foto y datos) y reverso (QR). GSAP la anima al entrar, la inclina
       con el mouse y la voltea. Sin GSAP o con movimiento reducido se ve
       igual, solo que quieta.
       ===================================================================== */
    .emp-layout { display:flex; gap:28px; align-items:flex-start; }
    .emp-sidebar { flex:0 0 320px; position:sticky; top:20px; display:flex; flex-direction:column; gap:16px; }

    .cred-escena { --mb-azul:#1b5a9e; --mb-azul-2:#2f7fd6; --mb-verde:#3f8a3a;
                   position:relative; padding-top:54px; perspective:1400px; }
    /* Cinta y broche */
    .cred-cinta { position:absolute; top:0; left:50%; width:30px; height:62px; margin-left:-15px; transform-origin:top center;
                  border-radius:0 0 6px 6px; background:linear-gradient(90deg, var(--mb-azul) 0 42%, var(--mb-verde) 42% 58%, var(--mb-azul) 58%);
                  box-shadow:inset 0 0 0 1px rgba(255,255,255,.12); }
    .cred-cinta::after { content:''; position:absolute; left:50%; bottom:-10px; width:18px; height:16px; margin-left:-9px;
                         border-radius:4px; background:linear-gradient(#e5e7eb, #9ca3af); box-shadow:0 2px 4px rgba(0,0,0,.18); }

    .cred { position:relative; transform-style:preserve-3d; transform-origin:50% -40px; will-change:transform; }
    .cred-cara { position:relative; overflow:hidden; border:1px solid var(--border); border-radius:22px; background:var(--surface);
                 box-shadow:0 1px 2px rgba(17,24,39,.05), 0 22px 48px -18px rgba(17,24,39,.28);
                 backface-visibility:hidden; -webkit-backface-visibility:hidden; }
    :root[data-theme="dark"] .cred-cara { box-shadow:0 22px 48px -18px rgba(0,0,0,.7); }
    .cred-reverso { position:absolute; inset:0; transform:rotateY(180deg); display:flex; flex-direction:column; }

    /* Ranura de la cinta */
    .cred-ranura { position:absolute; top:12px; left:50%; z-index:3; width:54px; height:9px; margin-left:-27px;
                   border-radius:999px; background:rgba(0,0,0,.28); box-shadow:inset 0 1px 2px rgba(0,0,0,.35); }

    /* Encabezado de marca */
    .cred-cab { position:relative; height:132px; padding:30px 20px 0; color:#fff;
                background:
                    radial-gradient(120% 140% at 100% 0%, rgba(255,255,255,.18), transparent 55%),
                    repeating-linear-gradient(135deg, rgba(255,255,255,.05) 0 2px, transparent 2px 9px),
                    linear-gradient(135deg, var(--mb-azul) 0%, var(--mb-azul-2) 100%); }
    .cred-cab::after { content:''; position:absolute; left:0; right:0; bottom:0; height:4px;
                       background:linear-gradient(90deg, var(--mb-verde) 0 33%, #fff 33% 36%, var(--mb-azul) 36%); opacity:.9; }
    .cred-marca { display:flex; align-items:center; gap:10px; }
    .cred-marca img { width:34px; height:auto; padding:3px; border-radius:9px; background:#fff; }
    .cred-marca strong { display:block; font-size:14px; font-weight:800; letter-spacing:.14em; line-height:1.1; }
    .cred-marca span { display:block; margin-top:2px; font-size:10px; font-weight:600; letter-spacing:.16em; opacity:.8; text-transform:uppercase; }

    /* Foto */
    .cred-foto { position:relative; z-index:2; width:118px; height:138px; margin:-46px auto 0; padding:4px;
                 border-radius:20px; background:var(--surface); box-shadow:0 10px 24px -10px rgba(17,24,39,.35); }
    .cred-foto > div { width:100%; height:100%; overflow:hidden; border-radius:16px; }
    .cred-foto img { display:block; width:100%; height:100%; object-fit:cover; }
    .cred-foto .cred-ini { display:flex; align-items:center; justify-content:center; width:100%; height:100%; font-size:38px; font-weight:800; }
    .cred-punto { position:absolute; right:-3px; bottom:-3px; width:20px; height:20px; border:4px solid var(--surface); border-radius:50%; }
    .cred-punto.green { background:#22c55e; } .cred-punto.yellow { background:#f59e0b; } .cred-punto.red { background:#ef4444; }

    .cred-cuerpo { padding:16px 22px 0; text-align:center; }
    .cred-nombre { margin:0; color:var(--text); font-size:19px; font-weight:800; line-height:1.2; letter-spacing:-.01em; overflow-wrap:anywhere; }
    .cred-puesto { margin:6px 0 0; color:var(--mb-verde); font-size:11px; font-weight:800; letter-spacing:.16em; text-transform:uppercase; }
    :root[data-theme="dark"] .cred-puesto { color:#6cc463; }
    .cred-estado { display:inline-flex; align-items:center; gap:6px; margin-top:10px; padding:3px 11px; border-radius:999px; font-size:12px; font-weight:700; }
    .cred-estado::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .cred-estado.green { background:var(--green-soft); color:var(--green); }
    .cred-estado.yellow { background:rgba(245,158,11,.14); color:#b45309; }
    .cred-estado.red { background:var(--danger-soft); color:var(--danger); }

    .cred-datos { display:grid; grid-template-columns:1fr 1fr; gap:12px 14px; margin:18px 0 0; padding:16px 0 0; border-top:1px dashed var(--border); text-align:left; }
    .cred-datos > div { min-width:0; }
    .cred-datos .ancho { grid-column:1 / -1; }
    .cred-datos dt { color:var(--muted); font-size:10px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; }
    .cred-datos dd { margin:3px 0 0; color:var(--text); font-size:13.5px; font-weight:600; overflow-wrap:anywhere; }
    .cred-datos dd.mono { font-family:ui-monospace,Consolas,monospace; font-size:13px; letter-spacing:.04em; }
    .cred-datos dd.tenue { color:var(--muted); font-weight:500; }

    .cred-pie { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:18px; padding:14px 22px 16px; background:var(--surface-2); border-top:1px solid var(--border); }
    .cred-barras { display:flex; align-items:stretch; gap:1.5px; height:30px; }
    .cred-barras i { display:block; background:var(--text); border-radius:1px; opacity:.85; }
    .cred-id { color:var(--muted); font-family:ui-monospace,Consolas,monospace; font-size:10.5px; letter-spacing:.14em; text-align:right; }
    .cred-id b { display:block; color:var(--text); font-size:13px; letter-spacing:.08em; }

    /* Reverso */
    .cred-rev-cab { height:44px; background:linear-gradient(135deg, var(--mb-azul), var(--mb-azul-2)); }
    .cred-rev-cuerpo { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding:20px 24px; text-align:center; }
    .cred-qr { width:150px; height:150px; padding:10px; border:1px solid var(--border); border-radius:16px; background:#fff; }
    .cred-qr svg, .cred-qr img { display:block; width:100%; height:100%; }
    .cred-rev-cuerpo p { margin:0; color:var(--muted); font-size:12px; line-height:1.5; }
    .cred-rev-cuerpo strong { color:var(--text); font-size:14px; }
    .cred-rev-logo { width:46px; height:auto; opacity:.9; }
    .cred-rev-pie { padding:12px 22px; border-top:1px solid var(--border); background:var(--surface-2); color:var(--muted); font-size:10.5px; letter-spacing:.06em; text-align:center; }

    /* Brillo holográfico que sigue al mouse */
    .cred-brillo { position:absolute; inset:0; z-index:4; pointer-events:none; opacity:0; border-radius:inherit; mix-blend-mode:soft-light;
                   background:radial-gradient(420px circle at var(--bx,50%) var(--by,30%), rgba(255,255,255,.75), rgba(120,190,255,.25) 30%, transparent 60%); }

    .cred-voltear { display:flex; align-items:center; justify-content:center; gap:7px; width:100%; height:36px; margin-top:12px; padding:0;
                    border:1px solid var(--border); border-radius:10px; background:var(--surface); color:var(--muted);
                    font:inherit; font-size:12.5px; font-weight:700; cursor:pointer; transition:color .15s, border-color .15s, background .15s; }
    .cred-voltear:hover { color:var(--primary); border-color:var(--primary); background:var(--primary-soft); }
    .cred-voltear:focus-visible { outline:2px solid var(--primary); outline-offset:2px; }
    .cred-voltear svg { width:15px; height:15px; }

    /* Acciones de la cuenta */
    .cred-acciones { padding:8px; border:1px solid var(--border); border-radius:18px; background:var(--surface); }
    .cred-acciones-t { margin:6px 10px 6px; color:var(--muted); font-size:10.5px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; }
    .emp-sidebar-actions { display:flex; flex-direction:column; gap:2px; }
    .emp-sidebar-actions form { margin:0; }
    .emp-sidebar-actions > a, .emp-sidebar-actions > form > button, .emp-sidebar-actions > button {
        display:flex; align-items:center; gap:11px; width:100%; min-height:42px; padding:0 12px; border:0; border-radius:11px;
        background:transparent; color:var(--text); font:inherit; font-size:13.5px; font-weight:600; text-align:left; text-decoration:none; cursor:pointer;
        transition:background .15s ease, color .15s ease, transform .15s ease; }
    .emp-sidebar-actions > a:hover, .emp-sidebar-actions > form > button:hover, .emp-sidebar-actions > button:hover { background:var(--surface-2); }
    .emp-sidebar-actions > a:active, .emp-sidebar-actions > form > button:active, .emp-sidebar-actions > button:active { transform:scale(.985); }
    .emp-sidebar-actions svg { flex:0 0 auto; width:16px; height:16px; color:var(--muted); }
    .emp-sidebar-actions .btn-primary { background:var(--primary-soft); color:var(--primary); }
    .emp-sidebar-actions .btn-primary svg { color:var(--primary); }
    .emp-sidebar-actions .btn-primary:hover { background:var(--primary); color:#fff; }
    .emp-sidebar-actions .btn-primary:hover svg { color:#fff; }
    .emp-sidebar-actions .btn-danger { color:var(--danger); }
    .emp-sidebar-actions .btn-danger svg { color:var(--danger); }
    .emp-sidebar-actions .btn-danger:hover { background:var(--danger-soft); }
    .emp-sidebar-actions .acc-sep { height:1px; margin:6px 10px; background:var(--border); }

    .emp-main { flex:1; min-width:0; }
    /* Pestañas: control segmentado con una píldora que se desliza. */
    .emp-tabs { position:relative; display:inline-flex; gap:2px; max-width:100%; margin-bottom:22px; padding:4px; overflow-x:auto;
                border:1px solid var(--border); border-radius:14px; background:var(--surface-2); scrollbar-width:none; }
    .emp-tabs::-webkit-scrollbar { display:none; }
    .emp-tab-ind { position:absolute; top:4px; bottom:4px; left:4px; width:0; border-radius:10px; background:var(--surface);
                   box-shadow:0 1px 2px rgba(17,24,39,.08), 0 4px 12px -4px rgba(17,24,39,.12); pointer-events:none; }
    :root[data-theme="dark"] .emp-tab-ind { box-shadow:0 4px 12px -4px rgba(0,0,0,.6); }
    .emp-tab { position:relative; z-index:1; display:flex; align-items:center; gap:8px; padding:9px 16px; border:0; border-radius:10px;
               background:none; color:var(--muted); font:inherit; font-size:13.5px; font-weight:700; white-space:nowrap; cursor:pointer;
               transition:color .2s ease; }
    .emp-tab:hover { color:var(--text); }
    .emp-tab.active { color:var(--primary); }
    .emp-tab:focus-visible { outline:2px solid var(--primary); outline-offset:1px; }
    .emp-tab svg { width:16px; height:16px; }
    /* Sin JavaScript la activa conserva su fondo. */
    .emp-tabs:not([data-tabs-listo]) .emp-tab.active { background:var(--surface); }

    .emp-tab-content { display:none; }
    .emp-tab-content.active { display:block; }

    /* Expediente Digital */
    .doc-upload-btn {
        display: flex; align-items: center; gap: 8px;
        padding: 12px 20px; border-radius: 12px;
        background: var(--primary); color: #fff;
        font-size: 14px; font-weight: 700; border: 1.5px solid rgba(255,255,255,.35);
        cursor: pointer; font-family: inherit; margin-bottom: 16px;
        transition: background .15s; box-shadow: 0 2px 0 rgba(0,0,0,.12);
    }
    .doc-upload-btn:hover { background: var(--primary-strong); }
    .doc-upload-btn svg { width: 18px; height: 18px; }
    .doc-list { display: flex; flex-direction: column; gap: 10px; }
    .doc-item {
        display: flex; align-items: center; gap: 14px;
        padding: 14px 16px; border: 1.5px solid #94a3b8;
        border-radius: 12px; background: var(--surface);
        transition: border .15s, box-shadow .15s;
        box-shadow: 0 1px 4px rgba(0,0,0,.03);
    }
    .doc-item:hover { border-color: var(--primary); box-shadow: 0 2px 12px rgba(0,122,255,.06); }
    .doc-icon {
        width: 42px; height: 42px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center; flex: 0 0 auto;
        border: 1.5px solid currentColor;
    }
    .doc-icon svg { width: 22px; height: 22px; }
    .doc-info { flex: 1; min-width: 0; }
    .doc-name { font-size: 14px; font-weight: 700; margin: 0; }
    .doc-meta { font-size: 12px; color: var(--muted); margin: 2px 0 0; }
    .doc-actions { display: flex; gap: 8px; flex: 0 0 auto; }
    .doc-btn {
        display: flex; align-items: center; gap: 5px;
        padding: 7px 13px; border-radius: 8px;
        font-size: 12.5px; font-weight: 600; cursor: pointer;
        font-family: inherit; border: 1.5px solid #94a3b8;
        background: var(--surface); color: var(--text);
        text-decoration: none; transition: all .15s;
    }
    .doc-btn:hover { background: var(--surface-2); }
    .doc-btn svg { width: 14px; height: 14px; }
    .doc-empty {
        text-align: center; padding: 40px 20px; color: var(--muted);
        border: 2px dashed #94a3b8; border-radius: 14px;
    }
    .doc-empty svg { width: 40px; height: 40px; margin-bottom: 10px; opacity: .4; }

    /* Asistencia y Turnos */
    .shift-layout { display: grid; grid-template-columns: 280px 1fr; gap: 20px; }
    .shift-calendar {
        background: var(--surface); border: 1.5px solid #94a3b8;
        border-radius: 14px; padding: 16px;
        box-shadow: 0 1px 4px rgba(0,0,0,.03);
    }
    .shift-cal-title { font-size: 14px; font-weight: 700; margin: 0 0 12px; text-align: center; }
    .shift-cal-grid {
        display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px;
    }
    .shift-cal-day-label {
        font-size: 10px; font-weight: 700; text-align: center;
        color: var(--muted); padding: 4px 0;
    }
    .shift-cal-cell {
        aspect-ratio: 1; display: flex; align-items: center; justify-content: center;
        font-size: 12px; font-weight: 600; border-radius: 7px;
        background: var(--surface-2); color: var(--text);
        border: 1px solid #94a3b8;
    }
    .shift-cal-cell.empty { border: none; }
    .shift-cal-cell.empty { background: transparent; }
    .shift-cal-cell.present { background: #e6ffe6; color: #15803d; font-weight: 700; }
    .shift-cal-cell.absent { background: #fee2e2; color: #dc2626; font-weight: 700; }
    .shift-cal-cell.today { border: 2px solid var(--primary); }
    .shift-cal-legend { display: flex; gap: 14px; margin-top: 12px; justify-content: center; }
    .shift-cal-legend-item { display: flex; align-items: center; gap: 5px; font-size: 11px; color: var(--muted); }
    .shift-cal-legend-dot { width: 10px; height: 10px; border-radius: 3px; }
    .shift-cal-legend-dot.present { background: #e6ffe6; border: 1px solid #22c55e; }
    .shift-cal-legend-dot.absent { background: #fee2e2; border: 1px solid #ef4444; }

    .shift-table-wrap {
        background: var(--surface); border: 1.5px solid #94a3b8;
        border-radius: 14px; overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,.03);
    }
    .shift-table-title { padding: 14px 16px; font-size: 14px; font-weight: 700; border-bottom: 1px solid #94a3b8; margin: 0; }
    .shift-table { width: 100%; border-collapse: collapse; }
    .shift-table th { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); padding: 10px 16px; text-align: left; border-bottom: 1px solid #94a3b8; }
    .shift-table td { font-size: 13px; padding: 10px 16px; border-bottom: 1px solid #94a3b8; }
    .shift-table tr:last-child td { border-bottom: none; }
    .shift-status { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 3px 8px; border-radius: 6px; }
    .shift-status.present { background: #e6ffe6; color: #15803d; }
    .shift-status.absent { background: #fee2e2; color: #dc2626; }
    .shift-status.late { background: #fef9c3; color: #a16207; }
    .shift-empty { text-align: center; padding: 30px; color: var(--muted); font-size: 13px; }

    /* Proyectos */
    .proj-empty { text-align: center; padding: 50px 20px; color: var(--muted); border: 2px dashed #94a3b8; border-radius: 14px; }
    .proj-empty svg { width: 40px; height: 40px; margin-bottom: 10px; opacity: .4; }

    /* Auditoría */
    .audit-list { display: flex; flex-direction: column; gap: 8px; }
    .audit-item {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 16px; border: 1.5px solid #94a3b8;
        border-radius: 10px; background: var(--surface);
        box-shadow: 0 1px 4px rgba(0,0,0,.03);
    }
    .audit-icon {
        width: 34px; height: 34px; border-radius: 9px;
        background: var(--surface-2); color: var(--muted);
        display: flex; align-items: center; justify-content: center; flex: 0 0 auto;
        border: 1.5px solid #94a3b8;
    }
    .audit-icon svg { width: 16px; height: 16px; }
    .audit-info { flex: 1; }
    .audit-action { font-size: 13.5px; font-weight: 600; margin: 0; }
    .audit-time { font-size: 12px; color: var(--muted); margin: 1px 0 0; }

    .js-cred .cred-escena { visibility:hidden; }
    @media (max-width: 900px) {
        .emp-layout { flex-direction: column; align-items:stretch; }
        .emp-sidebar { position: static; flex: none; width:100%; max-width:380px; margin:0 auto; }
        .shift-layout { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div style="margin-bottom:16px;">
        <a class="link" href="{{ route('admin.users.index') }}">← Volver a usuarios</a>
    </div>

    <div class="emp-layout">
        {{-- Credencial + acciones --}}
        @php
            $puesto = $user->position ?: ($user->is_admin ? 'Administrador' : 'Colaborador');
            $idEmpleado = $user->payroll_number ?: str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);
            // Código de barras decorativo, siempre igual para la misma persona.
            $semilla = md5('mb-' . $user->id . '-' . $idEmpleado);
            $barras = [];
            foreach (str_split($semilla) as $h) { $barras[] = 1 + (hexdec($h) % 3); }
            $urlFicha = route('admin.users.show', $user);
        @endphp
        <aside class="emp-sidebar">
            <div class="cred-escena" data-live="off">
                <span class="cred-cinta" aria-hidden="true"></span>
                <div class="cred" id="credencial">
                    {{-- Frente --}}
                    <div class="cred-cara cred-frente">
                        <span class="cred-ranura" aria-hidden="true"></span>
                        <span class="cred-brillo" aria-hidden="true"></span>
                        <div class="cred-cab">
                            <div class="cred-marca cred-anim">
                                <img src="{{ asset('images/medibuy-emblema.png') }}" alt="" width="34" height="39">
                                <div>
                                    <strong>GRUPO MEDIBUY</strong>
                                    <span>Credencial de colaborador</span>
                                </div>
                            </div>
                        </div>

                        <div class="cred-foto cred-anim">
                            <div>
                                @if($user->avatar)
                                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="object-position:{{ $user->avatarFoco() }};">
                                @else
                                    <span class="cred-ini" style="background:{{ $colors[0] }};color:{{ $colors[1] }};">{{ $init }}</span>
                                @endif
                            </div>
                            <span class="cred-punto {{ $si['dot'] }}" title="{{ $si['label'] }}"></span>
                        </div>

                        <div class="cred-cuerpo">
                            <h2 class="cred-nombre cred-anim">{{ $user->name }}</h2>
                            <p class="cred-puesto cred-anim">{{ $puesto }}</p>
                            <span class="cred-estado {{ $si['dot'] }} cred-anim">{{ $si['label'] }}</span>

                            <dl class="cred-datos">
                                <div class="cred-anim">
                                    <dt>No. de nómina</dt>
                                    <dd class="mono {{ $user->payroll_number ? '' : 'tenue' }}">{{ $user->payroll_number ?: 'Sin asignar' }}</dd>
                                </div>
                                <div class="cred-anim">
                                    <dt>Ingreso</dt>
                                    <dd class="{{ $user->fecha_ingreso ? '' : 'tenue' }}">{{ $user->fecha_ingreso?->format('d/m/Y') ?: 'Sin fecha' }}</dd>
                                </div>
                                <div class="ancho cred-anim">
                                    <dt>Teléfono</dt>
                                    <dd class="mono {{ $user->phone ? '' : 'tenue' }}">{{ $user->phone ?: 'No registrado' }}</dd>
                                </div>
                                <div class="ancho cred-anim">
                                    <dt>Correo</dt>
                                    <dd>{{ $user->email }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="cred-pie">
                            <div class="cred-barras" aria-hidden="true">
                                @foreach ($barras as $b)<i style="width:{{ $b }}px"></i>@endforeach
                            </div>
                            <div class="cred-id">ID<b>{{ $idEmpleado }}</b></div>
                        </div>
                    </div>

                    {{-- Reverso --}}
                    <div class="cred-cara cred-reverso" aria-hidden="true">
                        <span class="cred-brillo" aria-hidden="true"></span>
                        <div class="cred-rev-cab"></div>
                        <div class="cred-rev-cuerpo">
                            <img class="cred-rev-logo" src="{{ asset('images/medibuy-emblema.png') }}" alt="" width="46" height="53">
                            <div class="cred-qr">{!! \App\Support\CodigoQr::svg($urlFicha, 150) !!}</div>
                            <strong>{{ $user->name }}</strong>
                            <p>Escanea para abrir su ficha en Obsidiana.<br>Esta credencial es personal e intransferible.</p>
                        </div>
                        <div class="cred-rev-pie">GRUPO MEDIBUY · VENTA DE EQUIPO MÉDICO</div>
                    </div>
                </div>
                <button type="button" class="cred-voltear" id="credVoltear" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 1-15.5 6.2"/><path d="M3 12A9 9 0 0 1 18.5 5.8"/><polyline points="18 2 18.5 5.8 14.7 6.3"/><polyline points="6 22 5.5 18.2 9.3 17.7"/></svg>
                    <span>Ver reverso</span>
                </button>
            </div>

            <div class="cred-acciones">
                <p class="cred-acciones-t">Cuenta</p>
                <div class="emp-sidebar-actions">
                    @can('usuarios.aprobar')
                    @if ($user->isPending())
                        <form method="POST" action="{{ route('admin.users.approve', $user) }}">
                            @csrf
                            <button type="submit" class="btn-primary">
                                <x-gravityui-check width="16" height="16" />
                                Aprobar acceso
                            </button>
                        </form>
                    @endif
                    @if ($user->isBanned())
                        <form method="POST" action="{{ route('admin.users.unban', $user) }}">
                            @csrf
                            <button type="submit" class="btn-primary">
                                <x-gravityui-arrow-rotate-left width="16" height="16" />
                                Reactivar cuenta
                            </button>
                        </form>
                    @endif
                    @endcan

                    @can('usuarios.editar')
                    @if (! app(\App\Services\Administracion\CuentasDeUsuario::class)->rechazoAlEditarCuenta($user, auth()->user()))
                    <button type="button" class="btn-ghost" data-abrir-cuenta>
                        <x-gravityui-pencil width="16" height="16" />
                        Editar nombre, correo o contraseña
                    </button>
                    @endif
                    @endcan
                    @error('cuenta')<p class="uc-err" style="margin:2px 12px 6px;">{{ $message }}</p>@enderror

                    @if (auth()->user()->can('roles.gestionar') && ! $user->isAdmin())
                    <button type="button" class="btn-ghost" data-abrir-permisos>
                        <x-gravityui-star width="16" height="16" />
                        Administrar permisos
                    </button>
                    @endif

                    @if(auth()->user()?->isAdmin())
                    <form method="POST" action="{{ route('admin.users.toggleAdmin', $user) }}">
                        @csrf
                        <button type="submit" class="btn-ghost">
                            <x-gravityui-crown-diamond width="16" height="16" />
                            {{ $user->is_admin ? 'Quitar admin' : 'Hacer admin' }}
                        </button>
                    </form>
                    @endif

                    @can('usuarios.aprobar')
                    @unless ($user->isBanned())
                        <div class="acc-sep"></div>
                        <form method="POST" action="{{ route('admin.users.ban', $user) }}" data-confirm="¿Banear a este usuario?">
                            @csrf
                            <button type="submit" class="btn-danger">
                                <x-gravityui-ban width="16" height="16" />
                                Banear
                            </button>
                        </form>
                    @endunless
                    @endcan

                    {{-- Cualquier cuenta menos la propia; sus registros conservan su nombre. --}}
                    @can('usuarios.eliminar')
                    @if ($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                              data-confirm="Se elimina la cuenta de {{ $user->name }}: ya no podrá entrar ni aparecerá en el sistema. Lo que registró (ventas, checadas, nóminas…) se conserva con su nombre. No se puede deshacer."
                              data-confirm-title="Eliminar usuario" data-confirm-ok="Eliminar" data-confirm-danger>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">
                                <x-gravityui-trash-bin width="16" height="16" />
                                Eliminar
                            </button>
                        </form>
                    @endif
                    @endcan
                </div>
            </div>

            @if(auth()->user()?->isAdmin())
            {{-- NIP de aprobación: solo lo asigna un administrador. --}}
            <div class="nip-box" id="nip">
                <div class="nip-cab">
                    <span>NIP de aprobación</span>
                    <span class="nip-estado {{ $user->approval_pin_hash ? 'si' : '' }}">{{ $user->approval_pin_hash ? 'Asignado' : 'Sin NIP' }}</span>
                </div>
                <p class="nip-nota">Lo pide el sistema para corregir etapas de salida después de 72 h y otras acciones delicadas.</p>
                @error('nip')<p class="nip-err">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('admin.users.nip', $user) }}" class="nip-form">
                    @csrf
                    <input type="password" name="nip" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" placeholder="NIP (4 a 6 números)" autocomplete="new-password" required data-no-mayus>
                    <input type="password" name="nip_confirmation" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" placeholder="Repite el NIP" autocomplete="new-password" required data-no-mayus>
                    <button type="submit" class="nip-guardar">{{ $user->approval_pin_hash ? 'Cambiar NIP' : 'Asignar NIP' }}</button>
                </form>
                @if ($user->approval_pin_hash)
                    <form method="POST" action="{{ route('admin.users.nip.quitar', $user) }}"
                          data-confirm="{{ $user->name }} ya no podrá aprobar ni corregir con NIP." data-confirm-title="Quitar NIP" data-confirm-ok="Quitar">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="nip-quitar">Quitar NIP</button>
                    </form>
                @endif
            </div>
            <style>
                .nip-box { padding:16px; border:1px solid var(--border); border-radius:18px; background:var(--surface); text-align:left; }
                .nip-cab { display:flex; justify-content:space-between; align-items:center; gap:8px; color:var(--text); font-weight:700; font-size:13.5px; }
                .nip-estado { font-size:11.5px; font-weight:700; padding:2px 9px; border-radius:999px; background:var(--surface-2); color:var(--muted); }
                .nip-estado.si { background:var(--green-soft); color:var(--green); }
                .nip-nota { margin:6px 0 10px; font-size:12px; line-height:1.45; color:var(--muted); }
                .nip-err { margin:0 0 6px; font-size:12.5px; color:var(--danger); }
                .nip-form { display:flex; flex-direction:column; gap:8px; }
                .nip-form .pw-wrap { width:100%; min-width:0; }
                .nip-form input { width:100%; box-sizing:border-box; height:40px; padding:0 44px 0 12px; border:1px solid var(--border); border-radius:10px; background:var(--surface); color:var(--text); letter-spacing:.2em; outline:none; transition:border-color .15s, box-shadow .15s; }
                .nip-form input:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
                .nip-form .pw-toggle { width:auto; min-width:0; height:auto; margin:0; padding:6px; border:0; border-radius:6px; background:transparent; color:var(--muted); box-shadow:none; }
                .nip-form .pw-toggle:hover { background:var(--surface-2); color:var(--text); }
                .nip-guardar { height:40px; border:0; border-radius:10px; background:var(--primary); color:#fff; font:inherit; font-size:13.5px; font-weight:700; cursor:pointer; transition:background .15s; }
                .nip-guardar:hover { background:var(--primary-strong); }
                .nip-quitar { margin-top:8px; padding:0; border:0; background:none; color:var(--danger); font:inherit; font-size:12.5px; font-weight:600; cursor:pointer; }
            </style>
            @endif
        </aside>

        @can('usuarios.editar')
        @php $ec = $errors->getBag('cuenta'); @endphp
        <dialog class="uc-modal" id="ucModal" aria-labelledby="ucTitulo" @if ($ec->any()) data-reabrir @endif>
            <form method="POST" action="{{ route('admin.users.cuenta', $user) }}" class="uc-box" autocomplete="off">
                @csrf
                @method('PUT')
                <div class="uc-head">
                    <div>
                        <h3 id="ucTitulo">Editar cuenta</h3>
                        <p>Datos con los que {{ $user->id === auth()->id() ? 'entras' : 'entra' }} al sistema.</p>
                    </div>
                    <button type="button" class="uc-x" data-cerrar-cuenta aria-label="Cerrar">&times;</button>
                </div>

                <div class="uc-body">
                    <label for="ucNombre">Nombre</label>
                    <input id="ucNombre" type="text" name="name" required maxlength="255"
                           value="{{ $ec->any() ? old('name') : $user->name }}">
                    @if ($ec->has('name'))<p class="uc-err">{{ $ec->first('name') }}</p>@endif

                    <label for="ucCorreo" class="uc-mt">Correo</label>
                    <input id="ucCorreo" type="email" name="email" required maxlength="255" data-no-mayus
                           value="{{ $ec->any() ? old('email') : $user->email }}">
                    @if ($ec->has('email'))<p class="uc-err">{{ $ec->first('email') }}</p>@endif

                    <div class="uc-sep">
                        <strong>Contraseña nueva</strong>
                        <span>Déjala en blanco para no cambiarla.</span>
                    </div>
                    <label for="ucClave">Contraseña</label>
                    <input id="ucClave" type="password" name="password" minlength="8" autocomplete="new-password" data-no-mayus
                           placeholder="Mínimo 8 caracteres">
                    <label for="ucClave2" class="uc-mt">Repite la contraseña</label>
                    <input id="ucClave2" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" data-no-mayus>
                    @if ($ec->has('password'))<p class="uc-err">{{ $ec->first('password') }}</p>@endif
                    <p class="uc-nota">Al cambiarla se cierran sus sesiones abiertas{{ $user->id === auth()->id() ? ' en otros dispositivos' : '' }}.</p>
                </div>

                <div class="uc-foot">
                    <button type="button" class="btn btn--ghost" data-cerrar-cuenta>Cancelar</button>
                    <button type="submit" class="btn">Guardar cambios</button>
                </div>
            </form>
        </dialog>
        <style>
            .uc-modal { padding:0; border:0; background:transparent; max-width:none; max-height:none; overflow:visible; }
            .uc-modal::backdrop { background:rgba(2,6,23,.45); backdrop-filter:blur(3px); }
            .uc-modal[open] { animation:ucIn .18s cubic-bezier(.2,.8,.2,1); }
            @keyframes ucIn { from { opacity:0; transform:translateY(8px) scale(.98); } }
            .uc-box { display:flex; flex-direction:column; width:min(460px, calc(100vw - 32px)); max-height:calc(100dvh - 32px); overflow:hidden;
                      border:1px solid var(--border); border-radius:16px; background:var(--surface); box-shadow:0 30px 70px rgba(17,24,39,.22); }
            :root[data-theme="dark"] .uc-box { box-shadow:0 30px 70px rgba(0,0,0,.6); }
            .uc-head { display:flex; align-items:flex-start; gap:12px; padding:20px 22px 4px; }
            .uc-head > div { flex:1; min-width:0; }
            .uc-head h3 { margin:0; color:var(--text); font-size:18px; font-weight:700; letter-spacing:-.015em; }
            .uc-head p { margin:3px 0 0; color:var(--muted); font-size:13px; }
            .uc-x { width:32px; height:32px; padding:0; border:0; border-radius:8px; background:none; color:var(--muted); font-size:22px; line-height:1; cursor:pointer; }
            .uc-x:hover { background:var(--surface-2); color:var(--text); }
            .uc-body { padding:16px 22px 20px; overflow-y:auto; text-align:left; }
            .uc-body label { display:block; margin-bottom:6px; color:var(--muted); font-size:11.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
            .uc-body input { width:100%; box-sizing:border-box; height:42px; padding:0 13px; border:1px solid var(--border); border-radius:10px;
                             background:var(--surface); color:var(--text); font:inherit; font-size:14px; outline:none; transition:border-color .15s, box-shadow .15s; }
            .uc-body input:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
            .uc-body .pw-wrap { width:100%; }
            .uc-mt { margin-top:14px; }
            .uc-sep { display:flex; flex-direction:column; gap:2px; margin:20px 0 12px; padding-top:16px; border-top:1px solid var(--border); }
            .uc-sep strong { color:var(--text); font-size:14px; }
            .uc-sep span, .uc-nota { color:var(--muted); font-size:12.5px; }
            .uc-nota { margin:10px 0 0; }
            .uc-err { margin:6px 0 0; color:var(--danger); font-size:12.5px; }
            .uc-foot .btn { height:40px; padding:0 18px; border-radius:10px; font-weight:600; }
            .uc-foot { display:flex; justify-content:flex-end; gap:10px; padding:14px 22px; border-top:1px solid var(--border); background:var(--surface-2); }
            @media (max-width:560px) { .uc-foot { flex-direction:column-reverse; } .uc-foot > * { width:100%; justify-content:center; } }
        </style>
        <script>
            (function () {
                var modal = document.getElementById('ucModal');
                if (!modal) return;
                var abrir = function () {
                    modal.showModal();
                    var f = modal.querySelector('.uc-err') ? modal.querySelector('.uc-err').previousElementSibling : document.getElementById('ucNombre');
                    if (f && f.focus) f.focus();
                };
                document.querySelectorAll('[data-abrir-cuenta]').forEach(function (b) { b.addEventListener('click', abrir); });
                modal.querySelectorAll('[data-cerrar-cuenta]').forEach(function (b) { b.addEventListener('click', function () { modal.close(); }); });
                modal.addEventListener('click', function (e) { if (e.target === modal) modal.close(); });
                if (modal.hasAttribute('data-reabrir')) abrir();
            })();
        </script>
        @endcan

        {{-- Main area with tabs --}}
        <div class="emp-main">
            <div class="emp-tabs" role="tablist">
                <span class="emp-tab-ind" aria-hidden="true"></span>
                <button class="emp-tab active" data-tab="expediente" role="tab" aria-selected="true">
                    <x-gravityui-file-text />
                    Expediente digital
                </button>
                <button class="emp-tab" data-tab="asistencia" role="tab" aria-selected="false">
                    <x-gravityui-calendar />
                    Asistencia y turnos
                </button>
                <button class="emp-tab" data-tab="auditoria" role="tab" aria-selected="false">
                    <x-gravityui-shield-check />
                    Historial de auditoría
                </button>
            </div>

            {{-- Tab: Expediente Digital --}}
            <div class="emp-tab-content active" id="tab-expediente">
                <button type="button" class="doc-upload-btn" onclick="window.showToast && showToast('La subida de documentos llega pronto.', 'info')">
                    <x-gravityui-plus />
                    Subir Documento
                </button>

                @if($documents->isEmpty())
                    <div class="doc-empty">
                        <x-gravityui-file />
                        <p style="margin:0;font-weight:600;">No hay documentos en el expediente</p>
                        <p style="margin:4px 0 0;font-size:13px;">Sube el primer documento usando el botón superior.</p>
                    </div>
                @else
                    <div class="doc-list">
                        @foreach($documents as $doc)
                            <div class="doc-item">
                                <div class="doc-icon" style="background:{{ $fileTypeColor($doc->name) }}15;color:{{ $fileTypeColor($doc->name) }};">
                                    {!! $fileIcon($doc->name) !!}
                                </div>
                                <div class="doc-info">
                                    <p class="doc-name">{{ $doc->name }}</p>
                                    <p class="doc-meta">
                                        @if($doc->file_size)
                                            {{ number_format($doc->file_size / 1024, 1) }} KB
                                        @endif
                                        @if($doc->created_at)
                                            · Subido el {{ $doc->created_at->format('d/m/Y') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="doc-actions">
                                    <a href="{{ route('admin.users.documento', ['user' => $user, 'documento' => $doc->id]) }}" class="doc-btn" target="_blank" rel="noopener">
                                        <x-gravityui-eye />
                                        Ver
                                    </a>
                                    <a href="{{ route('admin.users.documento', ['user' => $user, 'documento' => $doc->id, 'descargar' => 1]) }}" class="doc-btn">
                                        <x-gravityui-arrow-down-to-line />
                                        Descargar
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Tab: Asistencia y Turnos --}}
            <div class="emp-tab-content" id="tab-asistencia">
                <div class="shift-layout">
                    {{-- Mini calendar --}}
                    <div class="shift-calendar">
                        <p class="shift-cal-title">{{ ucfirst($calendarTitle) }}</p>
                        <div class="shift-cal-grid">
                            @foreach($dayLabels as $dl)
                                <div class="shift-cal-day-label">{{ $dl }}</div>
                            @endforeach
                            @for($i = 1; $i < $startDay; $i++)
                                <div class="shift-cal-cell empty"></div>
                            @endfor
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $status = $shiftMap[$d] ?? null;
                                    $isToday = ($d === (int)$now->format('d'));
                                    $cls = 'shift-cal-cell';
                                    if ($status === 'present') $cls .= ' present';
                                    elseif ($status === 'absent') $cls .= ' absent';
                                    if ($isToday) $cls .= ' today';
                                @endphp
                                <div class="{{ $cls }}">{{ $d }}</div>
                            @endfor
                        </div>
                        <div class="shift-cal-legend">
                            <div class="shift-cal-legend-item">
                                <span class="shift-cal-legend-dot present"></span> Asistencia
                            </div>
                            <div class="shift-cal-legend-item">
                                <span class="shift-cal-legend-dot absent"></span> Falta
                            </div>
                        </div>
                    </div>

                    {{-- Recent shifts table --}}
                    <div class="shift-table-wrap">
                        <p class="shift-table-title">Registro de Turnos Recientes</p>
                        @if($shifts->isEmpty())
                            <div class="shift-empty">No hay registros de turnos para este usuario.</div>
                        @else
                            <table class="shift-table">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Entrada</th>
                                        <th>Salida</th>
                                        <th>Notas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($shifts as $shift)
                                        <tr>
                                            <td>{{ $shift->shift_date->format('d/m/Y') }}</td>
                                            <td>{{ $shift->time_in ? \Carbon\Carbon::parse($shift->time_in)->format('H:i') : '—' }}</td>
                                            <td>{{ $shift->time_out ? \Carbon\Carbon::parse($shift->time_out)->format('H:i') : '—' }}</td>
                                            <td>
                                                @if($shift->note)
                                                    <span class="shift-status {{ $shift->status }}">{{ $shift->note }}</span>
                                                @else
                                                    <span style="color:var(--muted);">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tab: Historial de Auditoría --}}
            <div class="emp-tab-content" id="tab-auditoria">
                @if($logs->isEmpty())
                    <div class="proj-empty">
                        <x-gravityui-shield-check />
                        <p style="margin:0;font-weight:600;">No hay registros de auditoría</p>
                        <p style="margin:4px 0 0;font-size:13px;">No se han registrado actividades para este usuario.</p>
                    </div>
                @else
                    <div class="audit-list">
                        @foreach($logs as $log)
                            <div class="audit-item">
                                <div class="audit-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M21 3l-7 7"/><path d="M9 21H3v-6M3 21l7-7"/></svg>
                                </div>
                                <div class="audit-info">
                                    <p class="audit-action">Inicio de sesión desde {{ $log->ip_address ?: 'IP desconocida' }}</p>
                                    <p class="audit-time">{{ $log->created_at?->format('d/m/Y H:i') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if (auth()->user()->can('roles.gestionar') && ! $user->isAdmin())
        @include('admin.users.partials.permisos')
    @endif

    @if(session('status'))
        <div style="position:fixed;bottom:20px;right:20px;background:var(--primary);color:#fff;padding:12px 20px;border-radius:10px;font-weight:600;font-size:14px;box-shadow:0 4px 20px rgba(0,0,0,.15);z-index:100;">
            {{ session('status') }}
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script>
    (function () {
        var quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var raiz = document.documentElement;
        function soltar() { raiz.classList.remove('js-cred'); }
        if (!quieto) { raiz.classList.add('js-cred'); setTimeout(soltar, 2500); }
        var tabs = document.querySelector('.emp-tabs');
        var ind = tabs && tabs.querySelector('.emp-tab-ind');

        // ---------- Pestañas ----------
        function moverIndicador(tab, animar) {
            if (!ind || !tab) return;
            var x = tab.offsetLeft - 4, w = tab.offsetWidth;
            if (window.gsap && animar && !quieto) gsap.to(ind, { x: x, width: w, duration: .45, ease: 'power3.out' });
            else { ind.style.transform = 'translateX(' + x + 'px)'; ind.style.width = w + 'px'; }
        }
        function mostrar(tab, animar) {
            document.querySelectorAll('.emp-tab').forEach(function (t) { t.classList.toggle('active', t === tab); t.setAttribute('aria-selected', t === tab); });
            document.querySelectorAll('.emp-tab-content').forEach(function (c) { c.classList.remove('active'); });
            var panel = document.getElementById('tab-' + tab.dataset.tab);
            panel.classList.add('active');
            moverIndicador(tab, animar);
            if (window.gsap && animar && !quieto) {
                var piezas = panel.querySelectorAll('.doc-upload-btn, .doc-item, .doc-empty, .shift-calendar, .shift-table-wrap, .audit-item, .proj-empty');
                gsap.fromTo(piezas, { autoAlpha: 0, y: 14 }, { autoAlpha: 1, y: 0, duration: .5, ease: 'power3.out', stagger: .04, clearProps: 'opacity,visibility,transform' });
            }
        }
        if (tabs) {
            tabs.setAttribute('data-tabs-listo', '1');
            document.querySelectorAll('.emp-tab').forEach(function (tab) {
                tab.addEventListener('click', function () { mostrar(tab, true); });
            });
            moverIndicador(tabs.querySelector('.emp-tab.active'), false);
            window.addEventListener('resize', function () { moverIndicador(tabs.querySelector('.emp-tab.active'), false); });
        }

        // ---------- Credencial ----------
        var cred = document.getElementById('credencial');
        var btn = document.getElementById('credVoltear');
        var volteada = false;

        function voltear() {
            volteada = !volteada;
            btn.setAttribute('aria-pressed', volteada);
            btn.querySelector('span').textContent = volteada ? 'Ver frente' : 'Ver reverso';
            cred.querySelector('.cred-frente').setAttribute('aria-hidden', volteada);
            cred.querySelector('.cred-reverso').setAttribute('aria-hidden', !volteada);
            if (window.gsap && !quieto) {
                gsap.to(cred, { rotationY: volteada ? 180 : 0, duration: .9, ease: 'back.out(1.4)' });
                gsap.fromTo(cred, { y: 0 }, { y: -10, duration: .3, yoyo: true, repeat: 1, ease: 'power2.out' });
            } else {
                cred.style.transform = volteada ? 'rotateY(180deg)' : '';
            }
        }
        if (cred && btn) btn.addEventListener('click', voltear);

        function animar() {
            if (!cred || !window.gsap || quieto) { soltar(); return; }
            soltar();
            var cinta = document.querySelector('.cred-cinta');
            gsap.set(cred, { transformPerspective: 1400 });

            // Entrada: la cinta baja, la credencial cae y se balancea hasta quedar quieta.
            var tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
            tl.from(cinta, { scaleY: 0, duration: .45, ease: 'power2.out' })
              .from(cred, { y: -90, rotation: -9, autoAlpha: 0, duration: 1.3, ease: 'elastic.out(1, .45)' }, '-=.15')
              .from(cred.querySelectorAll('.cred-frente .cred-anim'), { autoAlpha: 0, y: 12, duration: .5, stagger: .05 }, '-=1')
              .from(cred.querySelectorAll('.cred-barras i'), { scaleY: 0, transformOrigin: '50% 100%', duration: .35, stagger: .008 }, '-=.6')
              .from('.cred-voltear, .cred-acciones, .nip-box', { autoAlpha: 0, y: 16, duration: .5, stagger: .08, clearProps: 'opacity,visibility,transform' }, '-=.7')
              .from('.emp-tabs, .emp-tab-content.active > *', { autoAlpha: 0, y: 16, duration: .55, stagger: .06, clearProps: 'opacity,visibility,transform' }, '<');

            // Inclinación 3D y brillo siguiendo el mouse.
            var escena = cred.parentElement;
            var rx = gsap.quickTo(cred, 'rotationX', { duration: .6, ease: 'power3.out' });
            var ry = gsap.quickTo(cred, 'rotationY', { duration: .6, ease: 'power3.out' });
            var brillos = cred.querySelectorAll('.cred-brillo');
            escena.addEventListener('pointermove', function (e) {
                if (e.pointerType === 'touch') return;
                var r = cred.getBoundingClientRect();
                var px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
                if (px < 0 || px > 1 || py < 0 || py > 1) return;
                rx((.5 - py) * 12);
                ry((volteada ? 180 : 0) + (px - .5) * 16);
                brillos.forEach(function (b) {
                    b.style.setProperty('--bx', (px * 100) + '%');
                    b.style.setProperty('--by', (py * 100) + '%');
                });
                gsap.to(brillos, { opacity: .9, duration: .3, overwrite: 'auto' });
            });
            escena.addEventListener('pointerleave', function () {
                rx(0); ry(volteada ? 180 : 0);
                gsap.to(brillos, { opacity: 0, duration: .5, overwrite: 'auto' });
            });
        }

        if (window.gsap) animar();
        else {
            var s = document.querySelector('script[src*="gsap"]');
            if (s) s.addEventListener('load', animar);
        }
    })();
    </script>
@endsection
