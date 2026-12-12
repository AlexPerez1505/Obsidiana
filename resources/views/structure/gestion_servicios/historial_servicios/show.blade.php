@extends('structure.gestion_servicios.layout')

@section('title', 'Servicio ' . $service->service_number)

@section('service_content')
<style>
.resumen-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; align-items: start; }
.resumen-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 18px; box-shadow: var(--shadow); }
.resumen-title { display: flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 700; margin: 0 0 16px; color: var(--text); }
.resumen-detail { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
.resumen-detail:last-child { border-bottom: none; padding-bottom: 0; }
.resumen-label { color: var(--muted); font-weight: 600; }
.resumen-value { color: var(--text); text-align: right; }
.resumen-step { display: flex; align-items: center; gap: 12px; padding: 14px; border: 1px solid var(--border); border-radius: 14px; margin-bottom: 10px; background: var(--surface); }
.resumen-step--active { border-color: var(--primary); background: var(--primary-soft); }
.resumen-step--done { border-color: var(--green); background: var(--green-soft); }
.resumen-step-name { font-size: 14px; font-weight: 700; color: var(--text); }
.resumen-step-status { font-size: 12px; font-weight: 700; margin-top: 2px; }
.qr-code { font-family: monospace; word-break: break-all; background: var(--surface-2); padding: 10px; border-radius: 8px; font-size: 13px; }
@media (max-width: 900px) { .resumen-grid { grid-template-columns: 1fr; } }
</style>

<div class="card">
    <div class="wizard-header" style="margin-bottom:18px;">
        <div>
            <h1 class="section-title" style="font-size:22px; margin:0;">Servicio {{ $service->service_number }}</h1>
            <p class="muted" style="margin:6px 0 0;">{{ $service->service_type === 'externo' ? 'Mantenimiento externo' : 'Mantenimiento interno' }}</p>
        </div>
    </div>

    <div class="resumen-grid">
        @if($service->service_type !== 'externo')
        <!-- Código del producto -->
        <div class="resumen-card">
            <h3 class="resumen-title">Código del producto</h3>
            <div class="resumen-detail">
                <span class="resumen-label">Product code</span>
                <span class="resumen-value" style="font-weight:700;">{{ $service->serviceEquipment->product_code ?? 'N/A' }}</span>
            </div>

        </div>

        <!-- Ficha Técnica -->
        <div class="resumen-card">
            <h3 class="resumen-title">Ficha Técnica</h3>
            <div class="resumen-detail">
                <span class="resumen-label">Identificación</span>
                <span class="resumen-value">{{ $service->serviceEquipment->type_text ?? '—' }} | {{ $service->serviceEquipment->subtype_text ?? '—' }}</span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">No. de serie</span>
                <span class="resumen-value">{{ $service->serviceEquipment->serial_number ?? '—' }}</span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Marca / Modelo</span>
                <span class="resumen-value">{{ $service->serviceEquipment->brand_text ?? '—' }} {{ $service->serviceEquipment->model_text ?? '—' }}</span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Equipo de transporte</span>
                <span class="resumen-value">
                    @php
                        $transporte = $service->serviceEquipment->transport_case ?? null;
                        $transporteLbl = ['maletin' => 'Maletín', 'estuche' => 'Estuche', 'contenedor' => 'Contenedor', 'otro' => 'Otro'][$transporte] ?? null;
                    @endphp
                    @if ($transporte === 'otro' && $service->serviceEquipment->transport_case_other)
                        Otro: {{ $service->serviceEquipment->transport_case_other }}
                    @else
                        {{ $transporteLbl ?? '—' }}
                    @endif
                </span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Accesorios incluidos</span>
                <span class="resumen-value">
                    @if (is_null($service->serviceEquipment->accessories_included ?? null)) —
                    @elseif ($service->serviceEquipment->accessories_included)
                        Sí{{ $service->serviceEquipment->accessories_detail ? ': '.$service->serviceEquipment->accessories_detail : '' }}
                    @else No
                    @endif
                </span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Médico / Titular</span>
                <span class="resumen-value">{{ $service->customer?->nombre ?? '—' }} {{ $service->customer?->apellido ?? '' }}</span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Responsable</span>
                <span class="resumen-value" style="font-weight:700;">
                    @if($service->service_type === 'interno')
                        <x-ui.usuario :u="$service->internalTechnician" vacio="—" />
                    @else
                        <x-ui.usuario :u="$service->externalTechnician" vacio="—" />
                    @endif
                </span>
            </div>
            <div class="resumen-detail">
                <span class="resumen-label">Validación OS</span>
                <span class="resumen-value" style="color:var(--accent); font-weight:700;">{{ ucfirst($service->status) }}</span>
            </div>
        </div>
        @endif

        <!-- Ruta de Trabajo -->
        <div class="resumen-card" style="grid-column:1/-1;">
            <h3 class="resumen-title">Ruta de Trabajo</h3>
            @foreach($service->serviceTrackings as $track)
                @php
                    $stateClass = match($track->status) {
                        'completado' => 'resumen-step--done',
                        'pendiente' => $track->id === $service->serviceTrackings->last()->id ? 'resumen-step--active' : '',
                        default => '',
                    };
                    $statusColor = match($track->status) {
                        'completado' => 'var(--green)',
                        'pendiente' => 'var(--primary)',
                        default => 'var(--muted)',
                    };
                    $statusText = match($track->status) {
                        'completado' => 'COMPLETADO',
                        'pendiente' => 'PENDIENTE',
                        default => strtoupper($track->status),
                    };
                @endphp
                <div class="resumen-step {{ $stateClass }}">
                    <div style="flex:1;">
                        <div class="resumen-step-name">{{ $track->serviceStep?->name ?? 'Paso' }}</div>
                        <div class="resumen-step-status" style="color:{{ $statusColor }};">{{ $statusText }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
