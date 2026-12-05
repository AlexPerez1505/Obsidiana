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
    .emp-layout { display: flex; gap: 20px; align-items: flex-start; }
    .emp-sidebar {
        flex: 0 0 280px; position: sticky; top: 20px;
        background: var(--surface); border: 1.5px solid #94a3b8;
        border-radius: 16px; padding: 24px 20px; text-align: center;
        box-shadow: 0 2px 8px rgba(0,0,0,.04);
    }
    .emp-sidebar-avatar-wrap { position: relative; display: inline-block; margin-bottom: 14px; }
    .emp-sidebar-avatar {
        width: 96px; height: 96px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 32px; overflow: hidden;
        border: 3px solid #94a3b8;
    }
    .emp-sidebar-status-dot {
        position: absolute; bottom: 4px; right: 4px;
        width: 18px; height: 18px; border-radius: 50%;
        border: 3px solid var(--surface);
    }
    .emp-sidebar-status-dot.green { background: #22c55e; }
    .emp-sidebar-status-dot.yellow { background: #f59e0b; }
    .emp-sidebar-status-dot.red { background: #ef4444; }
    .emp-sidebar-name { font-size: 17px; font-weight: 800; margin: 0 0 4px; }
    .emp-sidebar-title {
        font-size: 11px; font-weight: 700; letter-spacing: .06em;
        text-transform: uppercase; color: var(--primary); margin: 0 0 10px;
    }
    .emp-sidebar-badge {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: 12px; font-weight: 600; padding: 4px 10px;
        border-radius: 20px; margin-bottom: 16px;
    }
    .emp-sidebar-badge.green { background: #e6ffe6; color: #15803d; }
    .emp-sidebar-badge.yellow { background: #fef9c3; color: #a16207; }
    .emp-sidebar-badge.red { background: #ffebeb; color: #ff4a4a; }
    .emp-sidebar-badge .dot { width: 7px; height: 7px; border-radius: 50%; }
    .emp-sidebar-badge.green .dot { background: #22c55e; }
    .emp-sidebar-badge.yellow .dot { background: #f59e0b; }
    .emp-sidebar-badge.red .dot { background: #ef4444; }

    .emp-sidebar-info { text-align: left; border-top: 1px solid #94a3b8; padding-top: 16px; }
    .emp-sidebar-info-item { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
    .emp-sidebar-info-item:last-child { margin-bottom: 0; }
    .emp-sidebar-info-icon {
        width: 34px; height: 34px; border-radius: 9px;
        background: var(--primary-soft); color: var(--primary);
        display: flex; align-items: center; justify-content: center; flex: 0 0 auto;
        border: 1.5px solid #94a3b8;
    }
    .emp-sidebar-info-icon svg { width: 16px; height: 16px; }
    .emp-sidebar-info-text { min-width: 0; }
    .emp-sidebar-info-label { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); margin: 0; }
    .emp-sidebar-info-value { font-size: 13.5px; font-weight: 600; margin: 1px 0 0; word-break: break-all; }

    .emp-sidebar-actions { margin-top: 16px; padding-top: 16px; border-top: 1px solid #94a3b8; display: flex; flex-direction: column; gap: 8px; }
    .emp-sidebar-actions a, .emp-sidebar-actions form button {
        display: flex; align-items: center; justify-content: center; gap: 7px;
        padding: 9px 14px; border-radius: 9px; font-size: 13px; font-weight: 700;
        text-decoration: none; cursor: pointer; font-family: inherit; border: 1.5px solid #94a3b8;
        transition: background .15s, border-color .15s, box-shadow .15s;
    }
    .emp-sidebar-actions .btn-primary { background: var(--primary); color: #fff; border-color: rgba(255,255,255,.35); box-shadow: 0 2px 0 rgba(0,0,0,.12); }
    .emp-sidebar-actions .btn-primary:hover { background: var(--primary-strong); }
    .emp-sidebar-actions .btn-ghost { background: var(--surface-2); color: var(--text); border: 1px solid #94a3b8; }
    .emp-sidebar-actions .btn-ghost:hover { background: var(--surface); }
    .emp-sidebar-actions .btn-danger { background: #fee2e2; color: #dc2626; }
    .emp-sidebar-actions .btn-danger:hover { background: #fecaca; }

    .emp-main { flex: 1; min-width: 0; }
    .emp-tabs {
        display: flex; gap: 2px; border-bottom: 2px solid #94a3b8;
        margin-bottom: 20px; overflow-x: auto;
    }
    .emp-tab {
        padding: 12px 18px; font-size: 14px; font-weight: 700;
        color: var(--muted); cursor: pointer; border: 1.5px solid transparent; border-radius: 10px 10px 0 0; background: none;
        font-family: inherit; border-bottom: 3px solid transparent;
        transition: color .15s, border .15s, background .15s; white-space: nowrap;
        margin-bottom: -2px; display: flex; align-items: center; gap: 7px;
    }
    .emp-tab:hover { background: var(--surface-2); border-color: #94a3b8; }
    .emp-tab:hover { color: var(--text); }
    .emp-tab.active { color: var(--primary); border-bottom-color: var(--primary); }
    .emp-tab svg { width: 16px; height: 16px; }

    .emp-tab-content { display: none; animation: empFade .25s ease; }
    .emp-tab-content.active { display: block; }
    @keyframes empFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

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

    @media (max-width: 900px) {
        .emp-layout { flex-direction: column; }
        .emp-sidebar { position: static; flex: none; }
        .shift-layout { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div style="margin-bottom:16px;">
        <a class="link" href="{{ route('admin.users.index') }}">← Volver a usuarios</a>
    </div>

    <div class="emp-layout">
        {{-- Sidebar --}}
        <aside class="emp-sidebar">
            <div class="emp-sidebar-avatar-wrap">
                <div class="emp-sidebar-avatar">
                    @if($user->avatar)
                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" style="width:100%;height:100%;object-fit:cover;object-position:{{ $user->avatarFoco() }};">
                    @else
                        <span style="background:{{ $colors[0] }};color:{{ $colors[1] }};width:100%;height:100%;display:flex;align-items:center;justify-content:center;">{{ $init }}</span>
                    @endif
                </div>
                <span class="emp-sidebar-status-dot {{ $si['dot'] }}"></span>
            </div>
            <h2 class="emp-sidebar-name">{{ $user->name }}</h2>
            <p class="emp-sidebar-title">{{ $user->position ?: ($user->is_admin ? 'Administrador' : 'Usuario') }}</p>
            <span class="emp-sidebar-badge {{ $si['dot'] }}">
                <span class="dot"></span>
                {{ $si['label'] }}
            </span>

            <div class="emp-sidebar-info">
                <div class="emp-sidebar-info-item">
                    <div class="emp-sidebar-info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    </div>
                    <div class="emp-sidebar-info-text">
                        <p class="emp-sidebar-info-label">Teléfono</p>
                        <p class="emp-sidebar-info-value">{{ $user->phone ?: 'No registrado' }}</p>
                    </div>
                </div>
                <div class="emp-sidebar-info-item">
                    <div class="emp-sidebar-info-icon">
                        <x-gravityui-credit-card />
                    </div>
                    <div class="emp-sidebar-info-text">
                        <p class="emp-sidebar-info-label">Nómina</p>
                        <p class="emp-sidebar-info-value">{{ $user->payroll_number ?: 'No asignado' }}</p>
                    </div>
                </div>
                <div class="emp-sidebar-info-item">
                    <div class="emp-sidebar-info-icon">
                        <x-gravityui-envelope />
                    </div>
                    <div class="emp-sidebar-info-text">
                        <p class="emp-sidebar-info-label">Correo</p>
                        <p class="emp-sidebar-info-value">{{ $user->email }}</p>
                    </div>
                </div>
            </div>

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
                @else
                    <form method="POST" action="{{ route('admin.users.ban', $user) }}" data-confirm="¿Banear a este usuario?">
                        @csrf
                        <button type="submit" class="btn-danger">
                            <x-gravityui-ban width="16" height="16" />
                            Banear
                        </button>
                    </form>
                @endif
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

                @can('usuarios.editar')
                @if (! app(\App\Services\Administracion\CuentasDeUsuario::class)->rechazoAlEditarCuenta($user, auth()->user()))
                <button type="button" class="btn-ghost" data-abrir-cuenta>
                    <x-gravityui-pencil width="16" height="16" />
                    Editar nombre, correo o contraseña
                </button>
                @endif
                @endcan
                @error('cuenta')<p class="uc-err" style="margin:0;">{{ $message }}</p>@enderror

                @can('usuarios.editar')
                <a href="{{ route('admin.users.permissions', $user) }}" class="btn-ghost">
                    <x-gravityui-star width="16" height="16" />
                    Administrar permisos
                </a>
                @endcan

                @if(auth()->user()?->isAdmin())
                <form method="POST" action="{{ route('admin.users.toggleAdmin', $user) }}">
                    @csrf
                    <button type="submit" class="btn-ghost">
                        <x-gravityui-crown-diamond width="16" height="16" />
                        {{ $user->is_admin ? 'Quitar admin' : 'Hacer admin' }}
                    </button>
                </form>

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
                        <button type="submit" class="btn-ghost">{{ $user->approval_pin_hash ? 'Cambiar NIP' : 'Asignar NIP' }}</button>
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
                    .nip-box { margin-top:12px; padding:12px; border:1px solid var(--border); border-radius:12px; background:var(--surface-2); text-align:left; }
                    .nip-cab { display:flex; justify-content:space-between; align-items:center; gap:8px; font-weight:700; font-size:13.5px; }
                    .nip-estado { font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:999px; background:var(--surface); color:var(--muted); }
                    .nip-estado.si { background:var(--green-soft); color:var(--green); }
                    .nip-nota { margin:6px 0 8px; font-size:12px; color:var(--muted); }
                    .nip-err { margin:0 0 6px; font-size:12.5px; color:var(--danger); }
                    .nip-form { display:flex; flex-direction:column; gap:6px; }
                    .nip-form .pw-wrap { width:100%; min-width:0; }
                    .nip-form input { width:100%; box-sizing:border-box; padding:8px 44px 8px 10px; border:1px solid var(--border); border-radius:8px; background:var(--surface); color:var(--text); letter-spacing:.2em; }
                    /* El formulario vive dentro de .emp-sidebar-actions, que
                       aplica estilo de botón ancho a todos sus botones. El
                       ojo debe conservar el estilo pequeño del campo. */
                    .nip-form .pw-toggle { width:auto; min-width:0; height:auto; margin:0; padding:6px; border:0; border-radius:6px; background:transparent; color:var(--muted); box-shadow:none; }
                    .nip-form .pw-toggle:hover { background:var(--surface-2); color:var(--text); }
                    .nip-quitar { margin-top:6px; padding:0; border:0; background:none; color:var(--danger); font-size:12.5px; cursor:pointer; }
                </style>
                @endif
            </div>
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
            <div class="emp-tabs">
                <button class="emp-tab active" data-tab="expediente">
                    <x-gravityui-file-text />
                    Expediente Digital
                </button>
                <button class="emp-tab" data-tab="asistencia">
                    <x-gravityui-calendar />
                    Asistencia y Turnos
                </button>
                <button class="emp-tab" data-tab="auditoria">
                    <x-gravityui-shield-check />
                    Historial de Auditoría
                </button>
            </div>

            {{-- Tab: Expediente Digital --}}
            <div class="emp-tab-content active" id="tab-expediente">
                <button class="doc-upload-btn" onclick="alert('Funcionalidad de subida de documentos próximamente')">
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

    @if(session('status'))
        <div style="position:fixed;bottom:20px;right:20px;background:var(--primary);color:#fff;padding:12px 20px;border-radius:10px;font-weight:600;font-size:14px;box-shadow:0 4px 20px rgba(0,0,0,.15);z-index:100;">
            {{ session('status') }}
        </div>
    @endif

    <script>
        document.querySelectorAll('.emp-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.emp-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.emp-tab-content').forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
            });
        });
    </script>
@endsection
