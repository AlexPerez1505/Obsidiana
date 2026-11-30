@extends('layouts.dashboard')
@section('title', 'Solicitud de materiales')
@section('page-title', 'Solicitar Material')
@section('page-sub', 'Gestion Administrativa > Solicitud de materiales')

@php
    $categories = $categories ?? [
        'Papelería',
        'Limpieza',
        'Herramientas',
        'Administración',
        'Ventas',
        'Logística y Envíos',
        'Almacén',
        'Mantenimiento de Equipo Médico',
        'Servicio Técnico',
        'Sistemas / TI',
        'Compras',
        'Marketing',
        'Seguridad e Higiene',
        'Mobiliario de Oficina',
        'Uniformes',
        'Publicidad',
        'Capacitación',
        'Combustible y Transporte',
        'Reparaciones Generales',
        'Hojalatería y Pintura',
        'Otros',
    ];
    $materialRequests = $materialRequests ?? [];
    $availableMaterials = $availableMaterials ?? [];
    $pendingCount = $pendingCount ?? collect($materialRequests)->where('status', 'pendiente')->count();
    $materialStats = $materialStats ?? [
        'total' => count($materialRequests),
        'drafts' => collect($materialRequests)->where('status', 'borrador')->count(),
        'approved' => collect($materialRequests)->whereIn('status', ['aprobada', 'entregada'])->count(),
    ];
    $materialRows = collect($materialRequests);
    $totalMateriales = $materialRows->count();
    $aprobadasMateriales = $materialRows->where('status', 'aprobada')->count();
    $entregadasMateriales = $materialRows->where('status', 'entregada')->count();
    $serieMateriales = \App\Support\KpiSerie::mensual($materialRows, 'registered_at', acumulado: true);
    $seriePendientesMateriales = \App\Support\KpiSerie::mensual($materialRows->where('status', 'pendiente'), 'registered_at');
    $pctAprobadasMateriales = \App\Support\KpiSerie::pct($aprobadasMateriales, $totalMateriales);
    $pctEntregadasMateriales = \App\Support\KpiSerie::pct($entregadasMateriales, $totalMateriales);
    $selectedCategory = old('category', $categories[0] ?? 'Otros');
    $selectedUrgency = old('urgency', 'Normal');
@endphp

@push('head')
<style>
    .materials-page {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .materials-crumb {
        display: flex;
        align-items: center;
        gap: 5px;
        color: var(--muted);
        font-size: 13px;
        font-weight: 700;
    }

    .materials-crumb a {
        color: var(--primary);
        text-decoration: none;
    }

    .materials-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
    }

    .materials-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .materials-new-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 46px;
        padding: 0 18px;
        border: 0;
        border-radius: 12px;
        background: linear-gradient(135deg, #1677ff, #4f46e5);
        color: #fff;
        font: inherit;
        font-weight: 900;
        cursor: pointer;
        box-shadow: 0 10px 24px rgba(22, 119, 255, .24);
    }

    .materials-new-button:hover {
        filter: brightness(1.08);
        transform: translateY(-1px);
    }

    .materials-new-button svg {
        width: 20px;
        height: 20px;
    }

    .materials-modal[hidden] {
        display: none;
    }

    .materials-modal {
        position: fixed;
        z-index: 80;
        inset: 0;
        display: grid;
        place-items: center;
        padding: 24px;
        background: rgba(3, 10, 25, .72);
        backdrop-filter: blur(5px);
    }

    .materials-modal-dialog {
        width: min(980px, 100%);
        max-height: min(900px, calc(100vh - 48px));
        overflow: auto;
        border: 1px solid #245889;
        border-radius: 18px;
        background: #0b1b34;
        color: #e8f1ff;
        box-shadow: 0 24px 70px rgba(0, 0, 0, .38);
    }

    .materials-modal-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 20px 24px;
        color: #fff;
        background: linear-gradient(125deg, #1558d6 0%, #1c67e9 58%, #1546a7 100%);
    }

    .materials-modal-banner h2 {
        margin: 0;
        font-size: 24px;
    }

    .materials-modal-banner p {
        margin: 4px 0 0;
        color: rgba(255, 255, 255, .86);
        font-size: 13px;
        font-weight: 700;
    }

    .materials-modal-close {
        width: 38px;
        height: 38px;
        border: 1px solid rgba(255, 255, 255, .45);
        border-radius: 10px;
        background: rgba(255, 255, 255, .12);
        color: #fff;
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
    }

    .materials-modal .materials-layout {
        display: block;
        padding: 10px;
    }

    .materials-modal .materials-panel {
        border-color: #245889;
        border-radius: 14px;
        background: #0f2949;
        box-shadow: none;
    }

    .materials-modal .side-panel {
        display: none;
    }

    .materials-home-overview {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 320px;
        gap: 18px;
        align-items: start;
    }

    .home-summary-panel {
        overflow: hidden;
    }

    /* Presentación compacta de revisión y resumen, igual al tablero de referencia. */
    .materials-home-overview {
        grid-template-columns: minmax(0, 1fr) 240px;
        gap: 12px;
    }

    .materials-home-overview .approvals-panel {
        min-height: 395px;
        overflow: hidden;
        border-color: #174f80;
        border-radius: 12px;
        background: linear-gradient(145deg, #0b2240 0%, #071a34 72%, #06162d 100%);
        box-shadow: inset 0 0 55px rgba(0, 116, 255, .08), 0 12px 30px rgba(0, 0, 0, .18);
    }

    .materials-home-overview .approvals-head {
        display: flex;
        align-items: center;
        padding: 13px 16px 11px;
        border-bottom-color: #17466f;
    }

    .approvals-heading-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin-right: 10px;
        border: 1px solid #1779c9;
        border-radius: 8px;
        background: #103b68;
        color: #69bdff;
        flex: 0 0 auto;
    }

    .approvals-heading {
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .approvals-heading-icon svg {
        width: 17px;
        height: 17px;
    }

    .materials-home-overview .approvals-head h3 {
        font-size: 15px;
        color: #f4f8ff;
    }

    .materials-home-overview .approvals-head p {
        margin-top: 2px;
        font-size: 10px;
        color: #9fc4e8;
    }

    .materials-home-overview .approvals-count {
        min-height: 26px;
        padding: 0 10px;
        background: #103d70;
        color: #5fb1ff;
        font-size: 10px;
    }

    .materials-home-overview .approvals-table {
        min-width: 760px;
    }

    .materials-home-overview .approvals-table th {
        padding: 9px 10px;
        background: #06172e;
        border-bottom-color: #17466f;
        color: #9cc9f5;
        font-size: 9px;
    }

    .materials-home-overview .approvals-table td {
        padding: 10px;
        border-bottom-color: #173b60;
        color: #e9f3ff;
        font-size: 10px;
    }

    .materials-home-overview .approvals-table td small {
        font-size: 9px;
    }

    .materials-home-overview .approval-status,
    .materials-home-overview .approval-action {
        min-height: 23px;
        padding: 0 8px;
        font-size: 9px;
    }

    .materials-home-overview .approval-action {
        border-radius: 999px;
        background: rgba(5, 24, 48, .7);
    }

    .materials-home-overview .approval-actions {
        flex-wrap: nowrap;
        gap: 5px;
    }

    .materials-home-overview .approval-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 27px;
        height: 25px;
        min-height: 25px;
        padding: 0;
        border-radius: 7px;
    }

    .materials-home-overview .approval-action svg {
        width: 14px;
        height: 14px;
    }

    .materials-home-overview .approval-action.approval-view {
        border-color: #3b77c5;
        color: #a9d5ff;
    }

    .materials-home-overview .approval-action.approve {
        border-color: #20a878;
        color: #42e09d;
    }

    .materials-home-overview .approval-action.reject {
        border-color: #d64b65;
        color: #ff7086;
    }

    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .material-request-modal[hidden] {
        display: none;
    }

    .material-request-modal {
        position: fixed;
        z-index: 90;
        inset: 0;
        display: grid;
        place-items: center;
        padding: 20px;
        background: rgba(2, 9, 22, .78);
        backdrop-filter: blur(4px);
    }

    .material-request-dialog {
        width: min(560px, 100%);
        overflow: hidden;
        border: 1px solid #28649b;
        border-radius: 14px;
        background: #0b203c;
        color: #eaf3ff;
        box-shadow: 0 25px 70px rgba(0, 0, 0, .42);
    }

    .material-request-dialog-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        border-bottom: 1px solid #1c4c79;
        background: linear-gradient(135deg, #123e72, #0c284c);
    }

    .material-request-dialog-head h3 {
        margin: 0;
        font-size: 17px;
    }

    .material-request-dialog-close {
        width: 30px;
        height: 30px;
        border: 1px solid #5688bd;
        border-radius: 8px;
        background: transparent;
        color: #fff;
        font-size: 20px;
        cursor: pointer;
    }

    .material-request-dialog-body {
        display: grid;
        gap: 11px;
        padding: 18px;
    }

    .material-request-detail {
        display: grid;
        grid-template-columns: 145px 1fr;
        gap: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #173d63;
        font-size: 13px;
    }

    .material-request-detail strong {
        color: #8db9e7;
    }

    .material-request-detail span {
        color: #f0f6ff;
        font-weight: 800;
    }

    .materials-home-overview .home-summary-panel {
        display: block;
        overflow: visible;
        border: 0;
        background: transparent;
        box-shadow: none;
    }

    .home-summary-panel .side-head {
        position: relative;
        margin-top: 10px;
        padding: 11px 12px 8px 38px;
        border: 1px solid #174f80;
        border-bottom: 0;
        border-radius: 10px 10px 0 0;
        background: linear-gradient(145deg, #102d51, #0a1d38);
    }

    .home-summary-panel .side-head:first-child {
        margin-top: 0;
    }

    .home-summary-panel .side-head::before {
        position: absolute;
        left: 12px;
        top: 12px;
        display: none;
    }

    .summary-head-icon {
        position: absolute;
        left: 10px;
        top: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        border: 1px solid #168bd4;
        border-radius: 7px;
        background: linear-gradient(145deg, #124d7d, #0b2b50);
        color: #65c4ff;
        box-shadow: 0 0 12px rgba(0, 157, 255, .16);
    }

    .summary-head-icon svg {
        width: 15px;
        height: 15px;
    }

    .home-summary-panel .side-head h3 {
        font-size: 12px;
        color: #f4f8ff;
    }

    .home-summary-panel .side-head p {
        margin-top: 1px;
        font-size: 9px;
        color: #9fc4e8;
    }

    .home-summary-panel .summary-list,
    .home-summary-panel .inventory-list,
    .home-summary-panel .flow-list {
        margin: 0;
        padding: 9px 12px 11px;
        border: 1px solid #174f80;
        border-radius: 0 0 10px 10px;
        background: #0b1e39;
    }

    .home-summary-panel .summary-list {
        box-shadow: inset 0 1px 0 rgba(76, 169, 255, .05);
    }

    .home-summary-panel .inventory-list {
        padding-top: 10px;
    }

    .home-summary-panel .inventory-list:empty::before {
        content: '';
    }

    .home-summary-panel .summary-list {
        gap: 8px;
    }

    .home-summary-panel .summary-item {
        grid-template-columns: 28px 1fr;
        gap: 8px;
    }

    .home-summary-panel .summary-dot,
    .home-summary-panel .flow-number {
        width: 24px;
        height: 24px;
        border-radius: 8px;
        font-size: 10px;
    }

    .home-summary-panel .summary-item strong,
    .home-summary-panel .flow-step strong {
        font-size: 10px;
        color: #f4f8ff;
    }

    .home-summary-panel .summary-item span,
    .home-summary-panel .flow-step span,
    .home-summary-panel .inventory-item span {
        font-size: 9px;
        color: #9fc4e8;
    }

    .home-summary-panel .inventory-list,
    .home-summary-panel .flow-list {
        gap: 8px;
    }

    .home-summary-panel .inventory-item {
        padding: 8px 0;
    }

    .home-summary-panel .inventory-item strong {
        color: #f4f8ff;
    }

    .home-summary-panel .flow-step {
        grid-template-columns: 24px 1fr;
        gap: 8px;
    }

    .materials-modal .materials-form {
        gap: 18px;
        padding: 18px;
    }

    .materials-modal .materials-field label {
        color: #e8f1ff;
        font-size: 13px;
    }

    .materials-modal .materials-control {
        min-height: 48px;
        border-color: #2c6092;
        border-bottom-width: 1px;
        background: #0a203d;
    }

    .materials-modal .field-icon {
        width: 42px;
        background: #12365d;
        border-color: #2c6092;
        color: #fff;
    }

    .materials-modal .field-icon svg,
    .materials-modal .materials-btn svg {
        color: #fff;
        stroke: currentColor;
    }

    .materials-modal .quantity-control button {
        color: #fff;
    }

    .materials-modal .materials-control input,
    .materials-modal .materials-control select,
    .materials-modal .materials-control textarea {
        color: #e8f1ff;
        font-size: 14px;
    }

    .materials-modal .materials-control input,
    .materials-modal .materials-control select {
        height: 46px;
    }

    .materials-modal .materials-control select,
    .materials-modal .materials-control select option {
        background: #0a203d;
        color: #e8f1ff;
    }

    .materials-modal .segment {
        min-height: 42px;
        border-color: #2c6092;
        background: #0a203d;
        color: #b8cce7;
    }

    .materials-modal .segment.is-active {
        background: #123c72;
        color: #69b5ff;
        box-shadow: inset 0 0 0 1px #1677ff;
    }

    .materials-modal .textarea-control {
        min-height: 112px;
    }

    .materials-modal .textarea-control textarea {
        min-height: 108px;
    }

    .materials-modal .materials-actions {
        padding-top: 0;
        border-top: 1px solid #245889;
        padding-top: 16px;
    }

    .materials-modal .materials-btn.ghost {
        border-color: #2c6092;
        background: #0a203d;
        color: #b9d7ff;
    }

    .materials-modal .materials-btn.primary {
        background: linear-gradient(135deg, #1677ff, #2563eb);
    }

    .materials-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .materials-heading-icon,
    .field-icon,
    .summary-dot,
    .flow-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }

    .materials-heading-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: var(--primary-soft);
        color: var(--primary);
    }

    .materials-heading-icon svg,
    .field-icon svg,
    .materials-btn svg {
        width: 20px;
        height: 20px;
    }

    .materials-heading h2 {
        margin: 0;
        color: var(--text);
        font-size: 24px;
        line-height: 1.12;
    }

    .materials-heading p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 14px;
        font-weight: 600;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 34px;
        padding: 0 12px;
        border-radius: 999px;
        background: var(--accent-soft);
        color: var(--accent);
        font-size: 13px;
        font-weight: 900;
        white-space: nowrap;
    }

    .status-pill::before {
        content: "";
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: currentColor;
    }

    .materials-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 320px;
        gap: 18px;
        align-items: start;
    }

    .materials-panel {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
        min-width: 0;
    }

    .materials-form {
        display: grid;
        gap: 22px;
        padding: 24px;
    }

    .materials-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .materials-field {
        min-width: 0;
    }

    .materials-field label {
        display: block;
        margin: 0 0 8px;
        color: var(--text);
        font-size: 15px;
        line-height: 1.2;
        font-weight: 900;
    }

    .materials-field-hint {
        display: block;
        margin-top: 7px;
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.35;
    }

    .materials-control {
        display: flex;
        align-items: center;
        min-height: 56px;
        overflow: hidden;
        border: 1px solid var(--border);
        border-bottom: 3px solid var(--green);
        border-radius: 12px;
        background: var(--surface-2);
        transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
    }

    .materials-control:focus-within {
        border-color: var(--primary);
        background: var(--surface);
        box-shadow: 0 0 0 3px rgba(0, 122, 255, .14);
    }

    .field-icon {
        align-self: stretch;
        width: 52px;
        background: color-mix(in srgb, var(--surface-2) 70%, var(--border));
        color: var(--muted);
        border-right: 1px solid var(--border);
    }

    .materials-control input,
    .materials-control select,
    .materials-control textarea {
        width: 100%;
        min-width: 0;
        border: 0;
        outline: 0;
        background: transparent;
        color: var(--text);
        font: inherit;
        font-size: 16px;
        font-weight: 700;
    }

    .materials-control input,
    .materials-control select {
        height: 53px;
        padding: 0 13px;
    }

    .materials-control select {
        cursor: pointer;
        background: var(--surface-2);
        color: var(--text);
    }

    .materials-control select option {
        background: #ffffff;
        color: #111827;
        font-weight: 700;
    }

    :root[data-theme="dark"] .materials-control select {
        background: var(--surface-2);
        color: var(--text);
        color-scheme: dark;
    }

    :root[data-theme="dark"] .materials-control select option {
        background: #0f1a30;
        color: #e8eef8;
    }

    :root[data-theme="dark"] .materials-control select option:checked {
        background: #1e40af;
        color: #ffffff;
    }

    .quantity-control {
        display: grid;
        grid-template-columns: 42px 1fr 42px;
        align-items: center;
        width: 100%;
        padding: 0 8px;
    }

    .quantity-control button {
        width: 34px;
        height: 34px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: var(--surface);
        color: var(--primary);
        font-size: 21px;
        font-weight: 900;
        cursor: pointer;
    }

    .quantity-control input {
        text-align: center;
        padding: 0;
    }

    .segmented {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .segment {
        min-height: 42px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface);
        color: var(--muted);
        font: inherit;
        font-size: 14px;
        font-weight: 900;
        cursor: pointer;
    }

    .segment.is-active {
        border-color: var(--primary);
        background: var(--primary-soft);
        color: var(--primary);
    }

    .textarea-control {
        align-items: stretch;
        min-height: 152px;
    }

    .textarea-control .field-icon {
        align-items: flex-start;
        padding-top: 16px;
    }

    .textarea-control textarea {
        min-height: 149px;
        padding: 14px;
        resize: vertical;
        line-height: 1.5;
        font-weight: 650;
    }

    .materials-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        padding-top: 4px;
    }

    .materials-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 46px;
        padding: 0 18px;
        border-radius: 12px;
        font: inherit;
        font-weight: 900;
        cursor: pointer;
    }

    .materials-btn.ghost {
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--primary);
    }

    .materials-btn.ghost:hover {
        background: var(--primary-soft);
    }

    .materials-btn.primary {
        border: 0;
        background: var(--primary);
        color: #fff;
        box-shadow: 0 10px 22px rgba(0, 122, 255, .18);
    }

    .materials-btn.primary:hover {
        background: var(--primary-strong);
    }

    .side-panel {
        overflow: hidden;
    }

    .side-head {
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
    }

    .side-head h3 {
        margin: 0;
        color: var(--text);
        font-size: 17px;
    }

    .side-head p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 13px;
        font-weight: 600;
    }

    .summary-list,
    .flow-list {
        display: grid;
        gap: 13px;
        padding: 16px 20px 18px;
    }

    .summary-item,
    .flow-step {
        display: grid;
        grid-template-columns: 30px 1fr;
        gap: 10px;
        align-items: start;
    }

    .summary-dot {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: var(--green-soft);
        color: var(--green);
        font-size: 13px;
        font-weight: 900;
    }

    .summary-item strong,
    .flow-step strong {
        display: block;
        color: var(--text);
        font-size: 14px;
    }

    .summary-item span,
    .flow-step span {
        color: var(--muted);
        font-size: 12.5px;
        line-height: 1.35;
        font-weight: 700;
    }

    .flow-list {
        padding-top: 0;
    }

    .flow-number {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: var(--surface-2);
        color: var(--muted);
        font-size: 13px;
        font-weight: 900;
    }

    .flow-step.is-current .flow-number {
        background: var(--primary-soft);
        color: var(--primary);
    }

    .inventory-list {
        display: grid;
        gap: 0;
        padding: 0 20px 18px;
    }

    .inventory-item {
        display: grid;
        gap: 3px;
        padding: 12px 0;
        border-bottom: 1px solid var(--border);
    }

    .inventory-item:last-child {
        border-bottom: 0;
    }

    .inventory-item strong {
        color: var(--text);
        font-size: 13px;
        line-height: 1.35;
    }

    .inventory-item span {
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
    }

    .approvals-panel {
        overflow: hidden;
    }

    .approvals-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--border);
    }

    .approvals-head h3 {
        margin: 0;
        color: var(--text);
        font-size: 18px;
    }

    .approvals-head p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 13px;
        font-weight: 700;
    }

    .approvals-count {
        min-height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        background: var(--primary-soft);
        color: var(--primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 900;
        white-space: nowrap;
    }

    .approvals-table-wrap {
        overflow-x: auto;
    }

    .approvals-table {
        width: 100%;
        min-width: 1040px;
        border-collapse: collapse;
        color: var(--text);
    }

    .approvals-table th {
        padding: 14px 16px;
        background: var(--surface-2);
        border-bottom: 1px solid var(--border);
        color: var(--muted);
        font-size: 12px;
        font-weight: 900;
        text-align: left;
        text-transform: uppercase;
    }

    .approvals-table td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--border);
        font-size: 13px;
        font-weight: 800;
        vertical-align: middle;
    }

    .approvals-table td small {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
    }

    .approval-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 26px;
        padding: 0 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 900;
        white-space: nowrap;
    }

    .approval-status.pending {
        background: var(--accent-soft);
        color: var(--accent);
    }

    .approval-status.draft {
        background: var(--primary-soft);
        color: var(--primary);
    }

    .approval-status.approved {
        background: var(--green-soft);
        color: var(--green);
    }

    .approval-status.rejected {
        background: var(--danger-soft);
        color: var(--danger);
    }

    .approval-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .approval-action {
        min-height: 32px;
        padding: 0 11px;
        border: 1px solid var(--border);
        border-radius: 9px;
        background: var(--surface);
        color: var(--text);
        font: inherit;
        font-size: 12px;
        font-weight: 900;
        cursor: pointer;
    }

    .approval-action.approve {
        border-color: color-mix(in srgb, var(--green) 45%, var(--border));
        color: var(--green);
    }

    .approval-action.reject {
        border-color: color-mix(in srgb, var(--danger) 45%, var(--border));
        color: var(--danger);
    }

    .approval-action:hover {
        background: var(--surface-2);
    }

    .approval-action:disabled {
        cursor: not-allowed;
        opacity: .45;
    }

    .approvals-table tbody tr.material-request-highlight td {
        background: rgba(37, 99, 235, .2);
        box-shadow: inset 0 1px 0 rgba(56, 189, 248, .5), inset 0 -1px 0 rgba(56, 189, 248, .5);
        transition: background .25s ease;
    }

    /* El diseño azul oscuro solo aplica al tema oscuro; en claro los paneles
       deben integrarse con el resto del panel y conservar el contraste. */
    :root[data-theme="light"] .materials-home-overview .approvals-panel {
        border-color: var(--border);
        background: var(--surface);
        box-shadow: var(--shadow);
    }

    :root[data-theme="light"] .materials-home-overview .approvals-head {
        border-bottom-color: var(--border);
    }

    :root[data-theme="light"] .materials-home-overview .approvals-head h3,
    :root[data-theme="light"] .home-summary-panel .side-head h3,
    :root[data-theme="light"] .home-summary-panel .summary-item strong,
    :root[data-theme="light"] .home-summary-panel .flow-step strong,
    :root[data-theme="light"] .home-summary-panel .inventory-item strong {
        color: var(--text);
    }

    :root[data-theme="light"] .materials-home-overview .approvals-head p,
    :root[data-theme="light"] .home-summary-panel .side-head p,
    :root[data-theme="light"] .home-summary-panel .summary-item span,
    :root[data-theme="light"] .home-summary-panel .flow-step span,
    :root[data-theme="light"] .home-summary-panel .inventory-item span {
        color: var(--muted);
    }

    :root[data-theme="light"] .approvals-heading-icon,
    :root[data-theme="light"] .summary-head-icon {
        border-color: var(--border);
        background: var(--primary-soft);
        color: var(--primary);
        box-shadow: none;
    }

    :root[data-theme="light"] .materials-home-overview .approvals-count {
        background: var(--primary-soft);
        color: var(--primary);
    }

    :root[data-theme="light"] .materials-home-overview .approvals-table th {
        background: var(--surface-2);
        border-bottom-color: var(--border);
        color: var(--muted);
    }

    :root[data-theme="light"] .materials-home-overview .approvals-table td {
        border-bottom-color: var(--border);
        color: var(--text);
    }

    :root[data-theme="light"] .materials-home-overview .approval-action {
        background: var(--surface);
    }

    :root[data-theme="light"] .materials-home-overview .approval-action:hover {
        background: var(--surface-2);
    }

    :root[data-theme="light"] .home-summary-panel .side-head,
    :root[data-theme="light"] .home-summary-panel .summary-list,
    :root[data-theme="light"] .home-summary-panel .inventory-list,
    :root[data-theme="light"] .home-summary-panel .flow-list {
        border-color: var(--border);
        background: var(--surface);
    }

    :root[data-theme="light"] .home-summary-panel .summary-dot,
    :root[data-theme="light"] .home-summary-panel .flow-number {
        background: var(--primary-soft);
        color: var(--primary);
    }

    :root[data-theme="light"] .materials-modal-dialog,
    :root[data-theme="light"] .material-request-dialog {
        border-color: var(--border);
        background: var(--surface);
        color: var(--text);
    }

    :root[data-theme="light"] .materials-modal .materials-panel {
        border-color: var(--border);
        background: var(--surface);
    }

    :root[data-theme="light"] .materials-modal .materials-field label {
        color: var(--text);
    }

    :root[data-theme="light"] .materials-modal .materials-control {
        border-color: var(--border);
        background: var(--surface-2);
    }

    :root[data-theme="light"] .materials-modal .field-icon {
        border-color: var(--border);
        background: var(--primary-soft);
        color: var(--primary);
    }

    :root[data-theme="light"] .materials-modal .field-icon svg,
    :root[data-theme="light"] .materials-modal .materials-btn.ghost svg {
        color: var(--primary);
        stroke: currentColor;
    }

    :root[data-theme="light"] .materials-modal .materials-control input,
    :root[data-theme="light"] .materials-modal .materials-control select,
    :root[data-theme="light"] .materials-modal .materials-control textarea {
        background: transparent;
        color: var(--text);
        color-scheme: light;
    }

    :root[data-theme="light"] .materials-modal .quantity-control button {
        border-color: var(--border);
        background: var(--surface);
        color: var(--primary);
    }

    :root[data-theme="light"] .materials-modal .materials-control select,
    :root[data-theme="light"] .materials-modal .materials-control select option {
        background: var(--surface-2);
        color: var(--text);
    }

    :root[data-theme="light"] .materials-modal .materials-btn.ghost {
        border-color: var(--border);
        background: var(--surface);
        color: var(--primary);
    }

    :root[data-theme="light"] .material-request-dialog-head {
        border-bottom-color: var(--border);
    }

    :root[data-theme="light"] .material-request-detail {
        border-bottom-color: var(--border);
    }

    :root[data-theme="light"] .material-request-detail strong {
        color: var(--muted);
    }

    :root[data-theme="light"] .material-request-detail span {
        color: var(--text);
    }

    @media (max-width: 1080px) {
        .materials-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 680px) {
        .materials-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .materials-row,
        .segmented {
            grid-template-columns: 1fr;
        }

        .materials-form {
            padding: 18px;
        }

        .materials-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .materials-btn {
            width: 100%;
        }

        .materials-header-actions {
            width: 100%;
        }

        .materials-new-button {
            width: 100%;
        }

        .materials-home-overview {
            grid-template-columns: 1fr;
        }

        .materials-modal {
            padding: 10px;
        }

        .materials-modal-dialog {
            max-height: calc(100vh - 20px);
        }
    }
</style>
@endpush

@section('content')
    <section class="materials-page">
        <div class="materials-header">
            <div class="materials-heading">
                <span class="materials-heading-icon" aria-hidden="true">
                    <x-gravityui-box />
                </span>
                <div>
                    <h2>Solicitudes de materiales</h2>
                    <p>Registra el insumo, cantidad y justificación para revisión.</p>
                </div>
            </div>
            <div class="materials-header-actions">
                <button class="materials-new-button" type="button" id="openMaterialForm">
                    <x-gravityui-plus />
                    Nuevo envío
                </button>
            </div>
        </div>

        <div class="kpi-row">
            <x-ui.kpi :value="$totalMateriales" label="Solicitudes registradas" color="blue" grafica="linea" :serie="$serieMateriales"
                      titulo="Total de solicitudes de material">
                <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h12v18H6z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg></x-slot:icon>
            </x-ui.kpi>
            <x-ui.kpi :value="$pendingCount" label="Pendientes de aprobar" color="amber" grafica="barras" :serie="$seriePendientesMateriales"
                      titulo="Solicitudes pendientes de revisión">
                <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></x-slot:icon>
            </x-ui.kpi>
            <x-ui.kpi :value="$aprobadasMateriales" :label="'Aprobadas · '.$pctAprobadasMateriales.'% del total'" color="green" grafica="dona"
                      :pct="$pctAprobadasMateriales" :leyenda-num="$totalMateriales" leyenda="solicitudes"
                      titulo="Solicitudes aprobadas">
                <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6L9 17l-5-5"/></svg></x-slot:icon>
            </x-ui.kpi>
            <x-ui.kpi :value="$entregadasMateriales" :label="'Entregadas · '.$pctEntregadasMateriales.'% del total'" color="blue" grafica="dona"
                      :pct="$pctEntregadasMateriales" :leyenda-num="$totalMateriales" leyenda="solicitudes"
                      titulo="Solicitudes entregadas">
                <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg></x-slot:icon>
            </x-ui.kpi>
        </div>

        <div class="materials-modal" id="materialsModal" hidden>
            <div class="materials-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="materialsModalTitle">
                <div class="materials-modal-banner">
                    <div>
                        <h2 id="materialsModalTitle">Nueva solicitud</h2>
                        <p>Registra el insumo, cantidad y justificación para revisión.</p>
                    </div>
                    <button class="materials-modal-close" type="button" id="closeMaterialForm" aria-label="Cerrar">×</button>
                </div>

        <div class="materials-layout">
            <section class="materials-panel" aria-label="Formulario para solicitar material">
                <form class="materials-form" id="materialsForm" method="POST" action="{{ route('admin.materials.store') }}">
                    @csrf

                    @if ($errors->any())
                        <div class="materials-panel" style="padding:12px 14px;border-color:rgba(220,38,38,.32);color:#dc2626;font-weight:800;">
                            Revisa los campos de la solicitud antes de enviarla.
                        </div>
                    @endif
                    <div class="materials-field">
                        <label for="category">Categoría</label>
                        <div class="materials-control">
                            <span class="field-icon" aria-hidden="true">
                                <x-gravityui-layout-cells />
                            </span>
                            <select id="category" name="category">
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="materials-row">
                        <div class="materials-field">
                            <label for="material">Material/Equipo/Etc</label>
                            <div class="materials-control">
                                <span class="field-icon" aria-hidden="true">
                                    <x-gravityui-box />
                                </span>
                                <input id="material" name="material_name" type="text" value="{{ old('material_name') }}" list="available-materials" autocomplete="off" placeholder="Ej. hojas carta, guantes, cable HDMI" required>
                                <datalist id="available-materials">
                                    @foreach ($availableMaterials as $availableMaterial)
                                        <option value="{{ $availableMaterial['name'] }}">{{ $availableMaterial['detail'] }}</option>
                                    @endforeach
                                </datalist>
                            </div>
                            @if (! empty($availableMaterials))
                                <small class="materials-field-hint">Sugerencias reales del inventario: {{ collect($availableMaterials)->take(3)->pluck('name')->implode(', ') }}</small>
                            @endif
                        </div>

                        <div class="materials-field">
                            <label for="quantity">Cantidad</label>
                            <div class="materials-control">
                                <span class="field-icon" aria-hidden="true">
                                    <x-gravityui-list-ul />
                                </span>
                                <div class="quantity-control">
                                    <button type="button" onclick="adjustQuantity(-1)" aria-label="Disminuir cantidad">-</button>
                                    <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" inputmode="numeric" required>
                                    <button type="button" onclick="adjustQuantity(1)" aria-label="Aumentar cantidad">+</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="materials-row">
                        <div class="materials-field">
                            <label for="unit">Unidad</label>
                            <div class="materials-control">
                                <span class="field-icon" aria-hidden="true">
                                    <x-gravityui-bars-ascending-align-left />
                                </span>
                                <select id="unit" name="unit">
                                    @foreach (['Pieza', 'Paquete', 'Caja', 'Kit', 'Servicio'] as $unitOption)
                                        <option value="{{ $unitOption }}" @selected(old('unit', 'Pieza') === $unitOption)>{{ $unitOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="materials-field">
                            <label for="required-date">Fecha requerida</label>
                            <div class="materials-control">
                                <span class="field-icon" aria-hidden="true">
                                    <x-gravityui-calendar />
                                </span>
                                <input id="required-date" name="required_date" type="date" value="{{ old('required_date', now()->addDay()->format('Y-m-d')) }}">
                            </div>
                        </div>
                    </div>

                    <div class="materials-field">
                        <label>Urgencia</label>
                        <div class="segmented" role="group" aria-label="Urgencia">
                            <button class="segment {{ $selectedUrgency === 'Normal' ? 'is-active' : '' }}" type="button" data-urgency="Normal">Normal</button>
                            <button class="segment {{ $selectedUrgency === 'Urgente' ? 'is-active' : '' }}" type="button" data-urgency="Urgente">Urgente</button>
                            <button class="segment {{ $selectedUrgency === 'Programada' ? 'is-active' : '' }}" type="button" data-urgency="Programada">Programada</button>
                        </div>
                        <input type="hidden" id="urgency" name="urgency" value="{{ $selectedUrgency }}">
                    </div>

                    <div class="materials-field">
                        <label for="justification">Justificación</label>
                        <div class="materials-control textarea-control">
                            <span class="field-icon" aria-hidden="true">
                                <x-gravityui-file-text />
                            </span>
                            <textarea id="justification" name="justification" placeholder="Describe la necesidad del equipo o insumo solicitado, su uso y urgencia.">{{ old('justification') }}</textarea>
                        </div>
                    </div>

                    <div class="materials-actions">
                        <button class="materials-btn ghost" type="button" onclick="showMaterialToast('Borrador guardado localmente.')">
                            <x-gravityui-floppy-disk />
                            Guardar borrador
                        </button>
                        <button class="materials-btn primary" type="submit">
                            <x-gravityui-paper-plane />
                            Enviar Solicitud
                        </button>
                    </div>
                </form>
            </section>

            <aside class="materials-panel side-panel" aria-label="Resumen de solicitud">
                <div class="side-head">
                    <h3>Resumen</h3>
                    <p>Estado actual de la solicitud</p>
                </div>

                <div class="summary-list">
                    <div class="summary-item">
                        <span class="summary-dot">1</span>
                        <span><strong id="summaryCategory">{{ $selectedCategory }}</strong>Categoría seleccionada</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-dot">2</span>
                        <span><strong id="summaryQuantity">1 Pieza</strong>Cantidad solicitada</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-dot">3</span>
                        <span><strong id="summaryUrgency">Normal</strong>Nivel de urgencia</span>
                    </div>
                </div>

                <div class="side-head">
                    <h3>Datos reales</h3>
                    <p>Registros guardados en la base</p>
                </div>

                <div class="summary-list">
                    <div class="summary-item">
                        <span class="summary-dot">{{ $materialStats['total'] }}</span>
                        <span><strong>Solicitudes</strong><span>Total registradas</span></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-dot">{{ $pendingCount }}</span>
                        <span><strong>Pendientes</strong><span>Listas para revision</span></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-dot">{{ $materialStats['drafts'] }}</span>
                        <span><strong>Borradores</strong><span>Guardados sin enviar</span></span>
                    </div>
                </div>

                <div class="side-head">
                    <h3>Inventario</h3>
                    <p>Productos cargados en la base</p>
                </div>

                <div class="inventory-list">
                    @forelse (array_slice($availableMaterials, 0, 5) as $availableMaterial)
                        <div class="inventory-item">
                            <strong>{{ $availableMaterial['name'] }}</strong>
                            <span>{{ $availableMaterial['category'] }} - Stock: {{ $availableMaterial['stock'] }}</span>
                        </div>
                    @empty
                        <div class="inventory-item">
                            <strong>Sin productos registrados</strong>
                            <span>Cuando se carguen productos, apareceran aqui.</span>
                        </div>
                    @endforelse
                </div>

                <div class="side-head">
                    <h3>Proceso</h3>
                    <p>Seguimiento administrativo</p>
                </div>

                <div class="flow-list">
                    <div class="flow-step is-current">
                        <span class="flow-number">1</span>
                        <span><strong>Solicitud</strong><span>El usuario captura y envía el requerimiento.</span></span>
                    </div>
                    <div class="flow-step">
                        <span class="flow-number">2</span>
                        <span><strong>Revisión</strong><span>Administración valida disponibilidad y prioridad.</span></span>
                    </div>
                    <div class="flow-step">
                        <span class="flow-number">3</span>
                        <span><strong>Entrega</strong><span>El encargado confirma la salida del material.</span></span>
                    </div>
                </div>
            </aside>
        </div>
            </div>
        </div>

        <div class="materials-home-overview">
        <section class="materials-panel approvals-panel" aria-label="Revision de solicitudes de material">
            <div class="approvals-head">
                <div class="approvals-heading">
                    <span class="approvals-heading-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="5" y="3" width="14" height="18" rx="2" />
                            <path d="M8 7h8M8 11h8M8 15h5" />
                        </svg>
                    </span>
                    <div>
                        <h3>Revision de solicitudes</h3>
                        <p>Aqui se aprueban o rechazan las solicitudes enviadas.</p>
                    </div>
                </div>
                <span class="approvals-count" id="approvalCount">{{ $pendingCount }} {{ $pendingCount === 1 ? 'pendiente' : 'pendientes' }}</span>
            </div>

            <div class="approvals-table-wrap">
                <table class="approvals-table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Material</th>
                            <th>Solicitante</th>
                            <th>Cantidad</th>
                            <th>Fecha requerida</th>
                            <th>Registro</th>
                            <th>Urgencia</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="materialsApprovalBody">
                        @forelse ($materialRequests as $requestRow)
                            <tr id="material-request-{{ $requestRow['id'] }}">
                                <td>{{ $requestRow['folio'] }}</td>
                                <td>{{ $requestRow['material_name'] }}<small>{{ $requestRow['category'] }}</small></td>
                                <td>{{ $requestRow['requester'] }}</td>
                                <td>{{ $requestRow['quantity'] }} {{ $requestRow['unit'] }}</td>
                                <td>{{ $requestRow['required_date'] }}</td>
                                <td>{{ $requestRow['registered_at'] }}</td>
                                <td>{{ $requestRow['urgency'] }}</td>
                                <td><span class="approval-status {{ $requestRow['status_class'] }}">{{ $requestRow['status_label'] }}</span></td>
                                <td>
                                    <div class="approval-actions">
                                        @if (auth()->user()?->isAdmin() && $requestRow['can_review'])
                                            <button class="approval-action approval-view" type="button"
                                                    data-view-request
                                                    data-folio="{{ $requestRow['folio'] }}"
                                                    data-material="{{ $requestRow['material_name'] }}"
                                                    data-category="{{ $requestRow['category'] }}"
                                                    data-requester="{{ $requestRow['requester'] }}"
                                                    data-reviewer="{{ $requestRow['reviewer'] }}"
                                                    data-reviewed-at="{{ $requestRow['reviewed_at'] }}"
                                                    data-quantity="{{ $requestRow['quantity'] }} {{ $requestRow['unit'] }}"
                                                    data-required-date="{{ $requestRow['required_date'] }}"
                                                    data-registered-at="{{ $requestRow['registered_at'] }}"
                                                    data-urgency="{{ $requestRow['urgency'] }}"
                                                    data-status="{{ $requestRow['status_label'] }}"
                                                    title="Ver solicitud" aria-label="Ver solicitud">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                                <span class="sr-only">Ver solicitud</span>
                                            </button>
                                            <form method="POST" action="{{ route('admin.materials.review', $requestRow['id']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="approve">
                                                <button class="approval-action approve" type="submit" title="Aprobar" aria-label="Aprobar">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>
                                                    <span class="sr-only">Aprobar</span>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.materials.review', $requestRow['id']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="reject">
                                                <button class="approval-action reject" type="submit" title="Rechazar" aria-label="Rechazar">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m7 7 10 10M17 7 7 17"/></svg>
                                                    <span class="sr-only">Rechazar</span>
                                                </button>
                                            </form>
                                        @else
                                            <button class="approval-action approval-view" type="button"
                                                    data-view-request
                                                    data-folio="{{ $requestRow['folio'] }}"
                                                    data-material="{{ $requestRow['material_name'] }}"
                                                    data-category="{{ $requestRow['category'] }}"
                                                    data-requester="{{ $requestRow['requester'] }}"
                                                    data-reviewer="{{ $requestRow['reviewer'] }}"
                                                    data-reviewed-at="{{ $requestRow['reviewed_at'] }}"
                                                    data-quantity="{{ $requestRow['quantity'] }} {{ $requestRow['unit'] }}"
                                                    data-required-date="{{ $requestRow['required_date'] }}"
                                                    data-registered-at="{{ $requestRow['registered_at'] }}"
                                                    data-urgency="{{ $requestRow['urgency'] }}"
                                                    data-status="{{ $requestRow['status_label'] }}"
                                                    title="Ver solicitud" aria-label="Ver solicitud">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                                <span class="sr-only">Ver solicitud</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">No hay solicitudes registradas en la base de datos.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="materials-panel home-summary-panel" aria-label="Resumen de solicitudes">
            <div class="side-head">
                <span class="summary-head-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 7l8 4 8-4-8-4Z"/><path d="m4 12 8 4 8-4M4 17l8 4 8-4"/></svg>
                </span>
                <h3>Resumen</h3>
                <p>Estado actual de las solicitudes</p>
            </div>

            <div class="summary-list">
                <div class="summary-item">
                    <span class="summary-dot">{{ $materialStats['total'] }}</span>
                    <span><strong>Solicitudes</strong><span>Total registradas</span></span>
                </div>
                <div class="summary-item">
                    <span class="summary-dot">{{ $pendingCount }}</span>
                    <span><strong>Pendientes</strong><span>Listas para revisión</span></span>
                </div>
                <div class="summary-item">
                    <span class="summary-dot">{{ $materialStats['drafts'] }}</span>
                    <span><strong>Borradores</strong><span>Guardados sin enviar</span></span>
                </div>
            </div>

            <div class="side-head">
                <span class="summary-head-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg>
                </span>
                <h3>Inventario</h3>
                <p>Productos cargados en la base</p>
            </div>

            <div class="inventory-list">
                @forelse (array_slice($availableMaterials, 0, 5) as $availableMaterial)
                    <div class="inventory-item">
                        <strong>{{ $availableMaterial['name'] }}</strong>
                        <span>{{ $availableMaterial['category'] }} - Stock: {{ $availableMaterial['stock'] }}</span>
                    </div>
                @empty
                    <div class="inventory-item">
                        <strong>Sin productos registrados</strong>
                        <span>Cuando se carguen productos, aparecerán aquí.</span>
                    </div>
                @endforelse
            </div>

            <div class="side-head">
                <span class="summary-head-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="m8.5 7.2 2.1 8.1M15.5 7.2l-2.1 8.1"/></svg>
                </span>
                <h3>Proceso</h3>
                <p>Seguimiento administrativo</p>
            </div>

            <div class="flow-list">
                <div class="flow-step is-current">
                    <span class="flow-number">1</span>
                    <span><strong>Solicitud</strong><span>El usuario captura y envía el requerimiento.</span></span>
                </div>
                <div class="flow-step">
                    <span class="flow-number">2</span>
                    <span><strong>Revisión</strong><span>Administración valida disponibilidad y prioridad.</span></span>
                </div>
                <div class="flow-step">
                    <span class="flow-number">3</span>
                    <span><strong>Entrega</strong><span>El encargado confirma la salida del material.</span></span>
                </div>
            </div>
        </aside>
        </div>

        <div class="material-request-modal" id="materialRequestModal" hidden>
            <div class="material-request-dialog" role="dialog" aria-modal="true" aria-labelledby="materialRequestTitle">
                <div class="material-request-dialog-head">
                    <h3 id="materialRequestTitle">Ver solicitud</h3>
                    <button type="button" class="material-request-dialog-close" id="closeRequestDetail" aria-label="Cerrar">×</button>
                </div>
                <div class="material-request-dialog-body">
                    <div class="material-request-detail"><strong>Folio</strong><span id="requestDetailFolio"></span></div>
                    <div class="material-request-detail"><strong>Material</strong><span id="requestDetailMaterial"></span></div>
                    <div class="material-request-detail"><strong>Categoría</strong><span id="requestDetailCategory"></span></div>
                    <div class="material-request-detail"><strong>Solicitante</strong><span id="requestDetailRequester"></span></div>
                    <div class="material-request-detail"><strong>Revisó</strong><span id="requestDetailReviewer"></span></div>
                    <div class="material-request-detail"><strong>Cantidad</strong><span id="requestDetailQuantity"></span></div>
                    <div class="material-request-detail"><strong>Fecha requerida</strong><span id="requestDetailRequiredDate"></span></div>
                    <div class="material-request-detail"><strong>Registro</strong><span id="requestDetailRegisteredAt"></span></div>
                    <div class="material-request-detail"><strong>Urgencia</strong><span id="requestDetailUrgency"></span></div>
                    <div class="material-request-detail"><strong>Estado</strong><span id="requestDetailStatus"></span></div>
                    <div class="material-request-detail"><strong>Fecha de revisión</strong><span id="requestDetailReviewedAt"></span></div>
                </div>
            </div>
        </div>
    </section>

    <script>
        const materialsModal = document.getElementById('materialsModal');
        const openMaterialForm = document.getElementById('openMaterialForm');
        const closeMaterialForm = document.getElementById('closeMaterialForm');

        function setMaterialFormOpen(open) {
            if (!materialsModal) return;
            materialsModal.hidden = !open;
            document.body.style.overflow = open ? 'hidden' : '';
            if (open) {
                window.setTimeout(() => document.getElementById('category')?.focus(), 80);
            }
        }

        openMaterialForm?.addEventListener('click', () => setMaterialFormOpen(true));
        closeMaterialForm?.addEventListener('click', () => setMaterialFormOpen(false));
        materialsModal?.addEventListener('click', (event) => {
            if (event.target === materialsModal) setMaterialFormOpen(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && materialsModal && !materialsModal.hidden) {
                setMaterialFormOpen(false);
            }
        });

        const category = document.getElementById('category');
        const quantity = document.getElementById('quantity');
        const unit = document.getElementById('unit');
        const urgencyInput = document.getElementById('urgency');
        const summaryCategory = document.getElementById('summaryCategory');
        const summaryQuantity = document.getElementById('summaryQuantity');
        const summaryUrgency = document.getElementById('summaryUrgency');

        function updateSummary() {
            if (summaryCategory && category) {
                summaryCategory.textContent = category.value;
            }

            if (summaryQuantity && quantity && unit) {
                summaryQuantity.textContent = `${quantity.value || 1} ${unit.value}`;
            }
        }

        function adjustQuantity(amount) {
            const current = parseInt(quantity.value || '1', 10);
            quantity.value = Math.max(1, current + amount);
            updateSummary();
        }

        category?.addEventListener('change', updateSummary);
        quantity?.addEventListener('input', updateSummary);
        unit?.addEventListener('change', updateSummary);

        document.querySelectorAll('.segment').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.segment').forEach((item) => item.classList.remove('is-active'));
                button.classList.add('is-active');
                if (urgencyInput) {
                    urgencyInput.value = button.dataset.urgency;
                }
                if (summaryUrgency) {
                    summaryUrgency.textContent = button.dataset.urgency;
                }
            });
        });

        if (summaryUrgency && urgencyInput) {
            summaryUrgency.textContent = urgencyInput.value;
        }

        updateSummary();

        const requestDetailModal = document.getElementById('materialRequestModal');
        const closeRequestDetail = document.getElementById('closeRequestDetail');
        const requestDetailFields = {
            folio: document.getElementById('requestDetailFolio'),
            material: document.getElementById('requestDetailMaterial'),
            category: document.getElementById('requestDetailCategory'),
            requester: document.getElementById('requestDetailRequester'),
            reviewer: document.getElementById('requestDetailReviewer'),
            quantity: document.getElementById('requestDetailQuantity'),
            requiredDate: document.getElementById('requestDetailRequiredDate'),
            registeredAt: document.getElementById('requestDetailRegisteredAt'),
            urgency: document.getElementById('requestDetailUrgency'),
            status: document.getElementById('requestDetailStatus'),
            reviewedAt: document.getElementById('requestDetailReviewedAt'),
        };

        function closeRequestModal() {
            if (requestDetailModal) {
                requestDetailModal.hidden = true;
                document.body.style.overflow = '';
            }
        }

        document.querySelectorAll('[data-view-request]').forEach((button) => {
            button.addEventListener('click', () => {
                Object.entries(requestDetailFields).forEach(([key, field]) => {
                    if (field) field.textContent = button.dataset[key] || '—';
                });
                if (requestDetailModal) {
                    requestDetailModal.hidden = false;
                    document.body.style.overflow = 'hidden';
                }
            });
        });

        closeRequestDetail?.addEventListener('click', closeRequestModal);
        requestDetailModal?.addEventListener('click', (event) => {
            if (event.target === requestDetailModal) closeRequestModal();
        });

        const linkedRequest = window.location.hash.startsWith('#material-request-')
            ? document.querySelector(window.location.hash)
            : null;
        if (linkedRequest) {
            linkedRequest.classList.add('material-request-highlight');
            linkedRequest.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(() => linkedRequest.classList.remove('material-request-highlight'), 4500);
        }

        @if ($errors->any())
            setMaterialFormOpen(true);
        @endif
    </script>
@endsection
