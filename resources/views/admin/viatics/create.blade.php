@extends('layouts.dashboard')

@section('title', 'Nuevo viaje')
@section('page-title', 'Nuevo viaje')
@section('page-sub', 'Registra los gastos y participantes del viaje')

@php($personasSeleccionadas = old('personas_viaje', ''))

@push('head')
<style>
/* Nuevo viaje: diseño del sistema (tokens, sin degradados ni colores fijos); claro y oscuro iguales. */
.trip-page{max-width:980px;margin:0 auto;padding:4px 0 40px}
.trip-page .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.trip-header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}
.trip-title{margin:0;color:var(--text);font-size:22px;font-weight:600;letter-spacing:-.01em}
.trip-cancel{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);font:inherit;font-size:14px;font-weight:600;text-decoration:none}
.trip-cancel:hover{background:var(--surface-2)}
.trip-header .trip-title{order:1}.trip-header .trip-cancel{order:2}.trip-header > span:empty{display:none}

/* Pasos */
.trip-progress{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 20px;counter-reset:paso}
.trip-progress span{display:flex;align-items:center;gap:9px;min-width:0;padding:10px 12px;border:1px solid var(--border);border-radius:10px;background:var(--surface);color:var(--muted);font-size:13px;font-weight:600}
.trip-progress span:before{content:counter(paso);counter-increment:paso;display:grid;place-items:center;flex:0 0 24px;width:24px;height:24px;border-radius:50%;background:var(--surface-2);color:var(--muted);font-size:12px;font-weight:700}
.trip-progress span:after{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.trip-progress span:nth-child(1):after{content:'Datos del viaje'}
.trip-progress span:nth-child(2):after{content:'Vehículo y dinero'}
.trip-progress span:nth-child(3):after{content:'Gastos'}
.trip-progress span:nth-child(4):after{content:'Confirmación'}
.trip-progress span.active{color:var(--text);border-color:color-mix(in srgb,var(--primary) 45%,var(--border))}
.trip-progress span.active:before{background:var(--primary);color:#fff}

.trip-step{display:none}.trip-step.active{display:block}
.trip-step-label{margin:0 0 2px;color:var(--muted);font-size:12.5px}
.trip-question{margin:0 0 14px;color:var(--text);font-size:18px;font-weight:600}

/* Tarjetas y campos */
.trip-card{margin-bottom:12px;padding:18px 20px;border:1px solid var(--border);border-radius:12px;background:var(--surface);color:var(--text)}
.trip-card h3{margin:0 0 12px;color:var(--text);font-size:14px;font-weight:600}
.trip-card h3 small{display:block;margin-top:2px;color:var(--muted);font-size:12px;font-weight:400}
.trip-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.trip-field{display:grid;gap:6px;min-width:0}
.trip-field.full{grid-column:1/-1}
.trip-field label{color:var(--muted);font-size:12.5px;font-weight:600}
.trip-field input,.trip-field select,.trip-field textarea{width:100%;box-sizing:border-box;min-height:42px;padding:0 12px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);font:inherit;font-size:14px}
.trip-field textarea{min-height:84px;padding:10px 12px;resize:vertical}
.trip-field select{height:42px;padding:0 10px}
.trip-field input:focus,.trip-field select:focus,.trip-field textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px var(--primary-soft)}
.trip-field input:disabled{background:var(--surface-2);color:var(--muted)}
.trip-help{margin:8px 0 0;color:var(--muted);font-size:12px}
.trip-error{margin-top:12px;padding:10px 12px;border-radius:9px;background:var(--danger-soft);color:var(--danger);font-size:13px}

/* Opciones (motivo, personas, vehículo) */
.trip-chips{display:flex;flex-wrap:wrap;gap:8px}
.trip-chip{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1px solid var(--border);border-radius:999px;background:var(--surface);color:var(--text);font:inherit;font-size:13.5px;font-weight:500;cursor:pointer;transition:border-color .15s,background .15s}
.trip-chip small{color:var(--muted)}
.trip-chip:hover{border-color:var(--primary)}
.trip-chip.selected{border-color:var(--primary);background:var(--primary-soft);color:var(--primary);font-weight:600}

/* Sí / No */
.trip-chips:has(> [data-money]),.trip-chips:has(> [data-toggle-expense]){display:inline-flex;flex-wrap:nowrap;gap:0;padding:3px;border:1px solid var(--border);border-radius:10px;background:var(--surface-2)}
.trip-chips:has(> [data-money]) .trip-chip,.trip-chips:has(> [data-toggle-expense]) .trip-chip{min-width:54px;justify-content:center;padding:6px 14px;border:0;border-radius:8px;background:transparent;color:var(--muted)}
.trip-chips:has(> [data-money]) .trip-chip.selected,.trip-chips:has(> [data-toggle-expense]) .trip-chip.selected{background:var(--surface);color:var(--primary);box-shadow:0 1px 3px rgba(15,23,42,.12)}

/* Contador y totales */
.trip-counter{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:14px;color:var(--text);font-size:14px;font-weight:600}
.trip-card > .trip-counter:first-child{margin-top:0}
.trip-counter-controls{display:flex;align-items:center;gap:10px}
.trip-counter-controls button{width:32px;height:32px;border:1px solid var(--border);border-radius:50%;background:var(--surface);color:var(--text);font-size:17px;line-height:1;cursor:pointer}
.trip-counter-controls button:hover{background:var(--surface-2)}
.trip-counter-controls strong{min-width:20px;text-align:center;font-size:16px}
.trip-extra-fields{margin-top:12px}
.trip-extra-fields[hidden]{display:none!important}
.trip-total{display:flex;align-items:center;justify-content:space-between;gap:14px;color:var(--text)}
.trip-total label{display:inline-flex;align-items:center;gap:8px;font-size:14px;font-weight:600;cursor:pointer}
.trip-total strong{font-size:20px;font-weight:700}
#tripSummary{margin:0 0 12px}

/* Botones */
.trip-footer{display:flex;justify-content:space-between;gap:12px;margin-top:18px}
.trip-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:0 18px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);font:inherit;font-size:14px;font-weight:600;cursor:pointer}
.trip-btn:hover{background:var(--surface-2)}
.trip-btn.primary{border-color:var(--primary);background:var(--primary);color:#fff}
.trip-btn.primary:hover{filter:brightness(1.05);background:var(--primary)}
.trip-footer #next{margin-left:auto}

/* Dinero entregado */
.trip-money-details{display:grid;gap:12px;margin-top:16px}
.trip-money-details[hidden]{display:none!important}
.trip-money-delivery{display:grid;grid-template-columns:1fr 1fr minmax(120px,.6fr) 40px;gap:10px;align-items:end}
.trip-money-delivery .trip-btn{min-width:40px;padding:0;height:42px}
.trip-money-add{justify-self:start;border-style:dashed}
.trip-money-total{text-align:right;color:var(--text);font-size:16px;font-weight:700}
.trip-money-fallback{display:grid;gap:8px}

/* Resumen (paso 4) */
.trip-summary-hero{display:grid;gap:6px;text-align:center}
.trip-summary-kicker,.trip-summary-label{color:var(--muted);font-size:12.5px}
.trip-summary-hero strong{color:var(--text);font-size:30px;font-weight:700;line-height:1.1}
.trip-summary-subtitle{margin:0;color:var(--muted);font-size:13.5px}
.trip-summary-bar{display:flex;height:8px;overflow:hidden;margin-top:10px;border-radius:999px;background:var(--surface-2)}
.trip-summary-bar span{min-width:4px}
.trip-summary-list{display:grid}
.trip-summary-row{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:16px;padding:11px 2px;border-bottom:1px solid var(--border)}
.trip-summary-row:last-child{border-bottom:0}
.trip-summary-name{display:flex;align-items:center;gap:10px;color:var(--text);font-weight:600}
.trip-summary-dot{width:9px;height:9px;flex:0 0 9px;border-radius:50%;background:var(--primary)}
.trip-summary-meta{display:block;margin:2px 0 0 19px;color:var(--muted);font-size:12px;font-weight:400}
.trip-summary-amount{text-align:right;color:var(--text);font-weight:700}
.trip-summary-percent{display:block;color:var(--muted);font-size:12px;font-weight:400}
.trip-summary-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:0 0 12px}
.trip-summary-stat{padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:var(--surface);color:var(--text)}
.trip-summary-stat strong{display:block;margin-top:4px;font-size:15px;overflow-wrap:anywhere}
.trip-summary-actions{display:grid;gap:8px;margin:0 0 12px}
.trip-summary-actions .trip-btn{width:100%}
.trip-step[data-step="3"] .trip-card:has(#ticket_photos){display:none}

@media(max-width:900px){.trip-summary-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){
    .trip-title{font-size:19px}
    .trip-progress{grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}
    .trip-progress span{justify-content:center;padding:8px}
    .trip-progress span:after{display:none}
    .trip-progress span.active:after{display:none}
    .trip-fields{grid-template-columns:1fr}.trip-field.full{grid-column:auto}
    .trip-card{padding:16px}
    .trip-counter{flex-wrap:wrap}
    .trip-summary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .trip-money-delivery{grid-template-columns:1fr 1fr}.trip-money-delivery .trip-field:nth-child(3){grid-column:1/-1}.trip-money-delivery .trip-btn{grid-column:2;grid-row:2}
    .trip-footer{position:sticky;bottom:0;padding:12px 0;background:var(--bg)}
}
</style>
@endpush

@section('content')
<div class="trip-page">
    <div class="trip-header"><a class="trip-cancel" href="{{ route('admin.viatics.index') }}">Cancelar</a><h1 class="trip-title">Nuevo viaje</h1><span></span></div>
    <div class="trip-progress"><span class="active"></span><span></span><span></span><span></span></div>
    <form method="POST" action="{{ route('admin.viatics.store') }}" enctype="multipart/form-data" id="tripForm">
        @csrf
        <input type="hidden" name="vehicle_id" id="vehicleId" value="{{ old('vehicle_id', $vehicles->first()?->id) }}"><input type="hidden" name="vehicle_name" id="vehicleName" value="{{ old('vehicle_name') }}"><input type="hidden" name="personas_viaje" id="travelers" value="{{ $personasSeleccionadas }}"><input type="hidden" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}"><input type="hidden" name="external_companions" id="externalCompanions" value="0"><input type="hidden" name="money_given" id="moneyGiven" value="0"><input type="hidden" name="additional" id="additionalTotal" value="0">

        <section class="trip-step active" data-step="0">
            <p class="trip-step-label">Paso 1 de 4</p><h2 class="trip-question">¿A dónde van y quién va?</h2>
            <div class="trip-card"><h3>Motivo del viaje</h3><div class="trip-chips" id="motives">@foreach(['Entrega','Instalación','Visita a cliente','Congreso / Expo','Servicio técnico','Recolección'] as $motivo)<button type="button" class="trip-chip" data-motive="{{ $motivo }}">{{ $motivo }}</button>@endforeach</div></div>
            <div class="trip-card"><h3>Descripción del viaje</h3><div class="trip-field"><label for="tripDescription" class="sr-only">Descripción del viaje</label><textarea name="description" id="tripDescription" maxlength="1000" placeholder="Describe el motivo o los detalles del viaje...">{{ old('description') }}</textarea><input type="hidden" id="description" value="{{ old('description') }}"></div></div>
            <div class="trip-card"><h3>¿A dónde van?<small>Elige el estado y luego el municipio.</small></h3><div class="trip-fields"><div class="trip-field"><label for="state">Estado</label><select id="state" name="state" data-municipios-url="{{ route('admin.viatics.municipios') }}"><option value="">Selecciona un estado</option>@foreach($estadosMx as $estadoMx)<option value="{{ $estadoMx }}" @selected(old('state') === $estadoMx)>{{ $estadoMx }}</option>@endforeach</select></div><div class="trip-field"><label for="place">Municipio</label><input id="place" name="place" list="placeMunicipios" value="{{ old('place') }}" autocomplete="off" placeholder="Primero elige el estado" @disabled(! old('state'))><datalist id="placeMunicipios"></datalist><span class="trip-help" id="placeAyuda" style="margin:0">Escribe para buscar. Si no aparece, escríbelo tal cual.</span></div><div class="trip-field"><label for="fecha_ida">Salida</label><input id="fecha_ida" type="date" name="fecha_ida" value="{{ old('fecha_ida') }}"></div><div class="trip-field"><label for="fecha_regreso">Regreso</label><input id="fecha_regreso" type="date" name="fecha_regreso" value="{{ old('fecha_regreso') }}"></div></div></div>
            <div class="trip-card"><h3>¿Quién viaja del equipo?</h3><div class="trip-chips" id="users">@foreach($users as $user)<button type="button" class="trip-chip {{ str_contains($personasSeleccionadas, $user->name) ? 'selected' : '' }}" data-user="{{ $user->name }}">{{ $user->name }}</button>@endforeach</div><p class="trip-help">Selecciona uno o varios usuarios del sistema.</p><div class="trip-counter"><span>Acompañantes externos <small class="trip-help">(clientes, técnicos)</small></span><div class="trip-counter-controls"><button type="button" data-external="-1">−</button><strong id="externalCount">0</strong><button type="button" data-external="1">+</button></div></div></div>
        </section>

        <section class="trip-step" data-step="1"><p class="trip-step-label">Paso 2 de 4</p><h2 class="trip-question">Vehículo y dinero del viaje</h2><div class="trip-card"><h3>Vehículo</h3><div class="trip-chips" id="vehicles">@foreach($vehicles as $vehiculo)@php($nombreVehiculo=trim($vehiculo->brand.' '.$vehiculo->model))<button type="button" class="trip-chip" data-vehicle-id="{{ $vehiculo->id }}" data-vehicle-name="{{ $nombreVehiculo }}">{{ $nombreVehiculo ?: 'Vehículo '.$vehiculo->id }}@if($vehiculo->plate_number) <small>({{ $vehiculo->plate_number }})</small>@endif</button>@endforeach<button type="button" class="trip-chip" data-vehicle-id="" data-vehicle-name="Transporte público">Transporte público</button></div></div><div class="trip-card"><div class="trip-counter"><strong>¿Les dieron dinero para el viaje?</strong><div class="trip-chips"><button type="button" class="trip-chip selected" data-money="no">No</button><button type="button" class="trip-chip" data-money="si">Sí</button></div></div><div class="trip-field" style="margin-top:18px"><label for="payer">¿Quién pagó los gastos?</label><select id="payer"><option value="">Elige</option>@foreach($users as $user)<option value="{{ $user->name }}">{{ $user->name }}</option>@endforeach</select></div></div></section>

        <section class="trip-step" data-step="2"><p class="trip-step-label">Paso 3 de 4</p><h2 class="trip-question">¿Qué gastaron?</h2><p class="trip-help" id="tripSummary">Registra los gastos del viaje</p><div class="trip-card"><h3>Carretera</h3><div class="trip-fields"><div class="trip-field"><label>Casetas (ida y vuelta)</label><input class="expense" type="number" min="0" step="0.01" name="tolls" value="{{ old('tolls', 0) }}" placeholder="$0.00"></div><div class="trip-field"><label>Gasolina</label><input class="expense" type="number" min="0" step="0.01" name="fuel" value="{{ old('fuel', 0) }}" placeholder="$0.00"></div></div></div><div class="trip-card"><h3>Comidas</h3><div class="trip-fields"><div class="trip-field"><label>Total de comidas</label><input class="expense" id="meals" type="number" min="0" step="0.01" name="meals" value="{{ old('meals', 0) }}" placeholder="$0.00"></div><div class="trip-field"><label>&nbsp;</label><button type="button" class="trip-btn" id="calculateMeals">Calcular comida</button></div></div></div><div class="trip-card"><div class="trip-counter"><strong>¿Hubo hospedaje?</strong><div class="trip-chips"><button type="button" class="trip-chip selected" data-toggle-expense="lodging" data-value="no">No</button><button type="button" class="trip-chip" data-toggle-expense="lodging" data-value="si">Sí</button></div></div><div class="trip-fields trip-extra-fields" data-extra-fields="lodging" hidden><div class="trip-field"><label>Noches</label><input type="number" min="0" name="dias_hospedaje" value="{{ old('dias_hospedaje', 0) }}"></div><div class="trip-field"><label>Total hospedaje</label><input class="expense" type="number" min="0" step="0.01" name="lodging" value="{{ old('lodging', 0) }}" placeholder="$0.00"></div></div></div><div class="trip-card"><div class="trip-counter"><strong>¿Pagaron estacionamiento?</strong><div class="trip-chips"><button type="button" class="trip-chip selected" data-toggle-expense="parking" data-value="no">No</button><button type="button" class="trip-chip" data-toggle-expense="parking" data-value="si">Sí</button></div></div><div class="trip-field trip-extra-fields" data-extra-fields="parking" hidden><label>Total estacionamiento</label><input class="expense" type="number" min="0" step="0.01" placeholder="$0.00"></div></div><div class="trip-card"><div class="trip-counter"><strong>¿Usaron taxi o Uber?</strong><div class="trip-chips"><button type="button" class="trip-chip selected" data-toggle-expense="taxi" data-value="no">No</button><button type="button" class="trip-chip" data-toggle-expense="taxi" data-value="si">Sí</button></div></div><div class="trip-field trip-extra-fields" data-extra-fields="taxi" hidden><label>Total de taxis/Uber</label><input class="expense" type="number" min="0" step="0.01" placeholder="$0.00"></div></div><div class="trip-card"><div class="trip-counter"><strong>Otros gastos <span class="trip-help">(material, propinas, etc.)</span></strong><button type="button" class="trip-btn" id="addOther">+ Agregar</button></div><div id="otherRows"></div></div><div class="trip-card"><div class="trip-total"><input type="hidden" name="fixed_fund" id="fixedFundValue" value="{{ old('fixed_fund', 0) }}"><label><input type="checkbox" id="fixedFund" @checked((float) old('fixed_fund', 0) > 0)> Fondo fijo de viaje ($500)</label><strong id="total">$0.00</strong></div><p class="trip-help">El total se actualiza conforme agregas gastos.</p></div></section>

        <section class="trip-step" data-step="3">
            <p class="trip-step-label">Paso 4 de 4</p><h2 class="trip-question">Revisa y guarda</h2>
            <div class="trip-card trip-summary-hero"><span class="trip-summary-kicker">Total del viaje</span><strong id="reviewTotal">$0.00</strong><p class="trip-summary-subtitle" id="reviewSubtitle">Sin destino · Sin fechas</p><div class="trip-summary-bar" id="reviewBar"></div></div>
            <div class="trip-card"><div class="trip-summary-list" id="reviewBreakdown"></div></div>
            <div class="trip-summary-stats"><div class="trip-summary-stat"><span class="trip-summary-label">Motivo</span><strong id="reviewMotive">—</strong></div><div class="trip-summary-stat"><span class="trip-summary-label">Duración</span><strong id="reviewDuration">—</strong></div><div class="trip-summary-stat"><span class="trip-summary-label">Viajan</span><strong id="reviewTravelers">—</strong></div><div class="trip-summary-stat"><span class="trip-summary-label">Vehículo</span><strong id="reviewVehicle">—</strong></div><div class="trip-summary-stat"><span class="trip-summary-label">Por persona por día</span><strong id="reviewPerDay">$0.00</strong></div></div>
            <div class="trip-card trip-summary-money"><span class="trip-summary-label">Dinero del viaje</span><div class="trip-summary-list"><div class="trip-summary-row"><div><strong id="reviewMoneyStatus">No se entregó dinero</strong><span class="trip-summary-meta" id="reviewPayer">Sin responsable</span></div><strong id="reviewMoney">$0.00</strong></div><div class="trip-summary-row"><strong>Total gastado</strong><strong id="reviewSpent">$0.00</strong></div><div class="trip-summary-row"><strong id="reviewBalanceLabel">Se le debe al responsable</strong><strong id="reviewBalance">$0.00</strong></div></div></div>
            <div class="trip-summary-actions"><button type="button" class="trip-btn" id="reimburseButton" hidden>Reembolsar <span id="reviewReimburse">$0.00</span></button><button type="button" class="trip-btn primary" id="copyWhatsApp">Copiar para WhatsApp</button><button type="button" class="trip-btn" id="showCopyText">Ver el texto que se copia</button></div>
            <div class="trip-card"><div class="trip-field"><label for="ticket_photos">Fotos de tickets</label><input id="ticket_photos" type="file" name="ticket_photos[]" accept="image/*" multiple></div></div>
        </section>

        <div class="trip-error" id="stepError" hidden></div>
        @if($errors->any())<div class="trip-error">{{ $errors->first() }}</div>@endif
        <div class="trip-footer"><button type="button" class="trip-btn" id="back" hidden>Atrás</button><button type="button" class="trip-btn primary" id="next">Siguiente</button></div>
    </form>
</div>

<script>
(()=>{let step=0,external=0;const steps=[...document.querySelectorAll('[data-step]')],bars=[...document.querySelectorAll('.trip-progress span')],$=id=>document.getElementById(id)||{},money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(n||0),users=()=>[...document.querySelectorAll('[data-user].selected')].map(x=>x.dataset.user),sync=()=>$('travelers').value=users().join(', '),total=()=>[...document.querySelectorAll('.expense')].reduce((s,x)=>s+(parseFloat(x.value)||0),0),refresh=()=>{steps.forEach((x,i)=>x.classList.toggle('active',i===step));bars.forEach((x,i)=>x.classList.toggle('active',i<=step));$('back').hidden=step===0;$('next').textContent=step===3?'Guardar viaje':'Siguiente';$('total').textContent=money(total());$('reviewPlace').textContent=$('place').value||'Sin destino';$('reviewDates').textContent=[$('fecha_ida').value,$('fecha_regreso').value].filter(Boolean).join(' → ')||'Sin fechas';$('reviewUsers').textContent=$('travelers').value||'Sin participantes';$('reviewVehicle').textContent=$('vehicleName').value||'Sin vehículo';$('reviewTotal').textContent=money(total())};const error=message=>{const box=$('stepError');box.textContent=message;box.hidden=false};const validate=()=>{if(step===0){if(!$('description').value)return 'Selecciona el motivo del viaje.';if(!$('state').value)return 'Elige el estado del viaje.';if(!$('place').value.trim())return 'Escribe o elige el municipio del viaje.';if(!$('fecha_ida').value)return 'Selecciona la fecha de salida.';if(!$('fecha_regreso').value)return 'Selecciona la fecha de regreso.';if(!$('travelers').value)return 'Selecciona al menos una persona del equipo.'}if(step===1&&!$('vehicleName').value)return 'Selecciona el vehículo del viaje.';return ''};document.querySelectorAll('[data-motive]').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('[data-motive]').forEach(x=>x.classList.remove('selected'));b.classList.add('selected');$('description').value=b.dataset.motive;if($('tripDescription'))$('tripDescription').value=b.dataset.motive;$('stepError').hidden=true}));document.querySelectorAll('[data-user]').forEach(b=>b.addEventListener('click',()=>{b.classList.toggle('selected');sync();$('stepError').hidden=true;refresh()}));document.querySelectorAll('[data-vehicle-id]').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('[data-vehicle-id]').forEach(x=>x.classList.remove('selected'));b.classList.add('selected');$('vehicleId').value=b.dataset.vehicleId;$('vehicleName').value=b.dataset.vehicleName;$('stepError').hidden=true;refresh()}));document.querySelectorAll('[data-money]').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('[data-money]').forEach(x=>x.classList.remove('selected'));b.classList.add('selected')}));document.querySelectorAll('[data-external]').forEach(b=>b.addEventListener('click',()=>{external=Math.max(0,external+Number(b.dataset.external));$('externalCount').textContent=external}));document.querySelectorAll('.expense').forEach(x=>x.addEventListener('input',refresh));$('tripDescription')?.addEventListener('input',e=>$('description').value=e.target.value);$('next').addEventListener('click',()=>{if(step<3){const message=validate();if(message){error(message);return}$('stepError').hidden=true;step++;refresh()}else $('tripForm').submit()});$('back').addEventListener('click',()=>{if(step>0){step--;refresh()}});refresh()})();
</script>
<script>
const payer=document.getElementById('payer');const selectedTraveler=()=>document.querySelector('[data-user].selected')?.dataset.user;if(payer&&!payer.value&&selectedTraveler()){const option=[...payer.options].find(x=>x.value===selectedTraveler());if(option)payer.value=option.value}document.querySelectorAll('[data-user]').forEach(button=>button.addEventListener('click',()=>{const option=[...payer?.options||[]].find(x=>x.value===selectedTraveler());if(payer&&option&&!payer.value)payer.value=option.value}));
document.querySelectorAll('[data-toggle-expense]').forEach(button=>button.addEventListener('click',()=>{const key=button.dataset.toggleExpense;document.querySelectorAll('[data-toggle-expense="'+key+'"]').forEach(x=>x.classList.remove('selected'));button.classList.add('selected');const fields=document.querySelector('[data-extra-fields="'+key+'"]');if(fields)fields.hidden=button.dataset.value!=='si'}));
document.getElementById('calculateMeals')?.addEventListener('click',()=>{const people=Math.max(1,document.querySelectorAll('[data-user].selected').length);const from=new Date(document.getElementById('fecha_ida').value||new Date()),to=new Date(document.getElementById('fecha_regreso').value||from);const days=Math.max(1,Math.round((to-from)/86400000)+1);document.getElementById('meals').value=people*days*250;document.getElementById('meals').dispatchEvent(new Event('input',{bubbles:true}))});
document.getElementById('addOther')?.addEventListener('click',()=>{const row=document.createElement('div');row.className='trip-fields';row.style.marginTop='14px';row.innerHTML='<div class="trip-field"><label>¿Qué fue?</label><input class="expense" type="text" placeholder="Material, propina... "></div><div class="trip-field"><label>Monto</label><input class="expense other-amount" type="number" min="0" step="0.01" placeholder="$0.00"></div>';document.getElementById('otherRows').appendChild(row);row.querySelector('.other-amount').addEventListener('input',()=>{const total=[...document.querySelectorAll('.expense')].reduce((s,x)=>s+(parseFloat(x.value)||0),0)+(document.getElementById('fixedFund').checked?500:0);document.getElementById('total').textContent=new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(total)});});
document.getElementById('addOther')?.replaceChildren(document.createTextNode('Agregar'));
document.getElementById('fixedFund')?.addEventListener('change',()=>{const fund=document.getElementById('fixedFund').checked?500:0;document.getElementById('fixedFundValue').value=fund;const total=[...document.querySelectorAll('.expense')].reduce((s,x)=>s+(parseFloat(x.value)||0),0)+fund;document.getElementById('total').textContent=new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(total)});
const updateTripTotal=()=>{const fund=document.getElementById('fixedFund')?.checked?500:0;if(document.getElementById('fixedFundValue'))document.getElementById('fixedFundValue').value=fund;const total=[...document.querySelectorAll('.expense')].reduce((s,x)=>s+(parseFloat(x.value)||0),0)+fund;document.getElementById('total').textContent=new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(total)};document.querySelectorAll('.expense').forEach(x=>x.addEventListener('input',updateTripTotal));updateTripTotal();
</script>
<script>
// Estado → municipios de ese estado (catálogo INEGI). El municipio se puede
// buscar escribiendo; si no aparece, se escribe a mano.
(() => {
    const estado = document.getElementById('state');
    const lugar = document.getElementById('place');
    const lista = document.getElementById('placeMunicipios');
    const ayuda = document.getElementById('placeAyuda');
    if (!estado || !lugar || !lista) return;
    const cache = {};

    const pintar = (municipios) => {
        lista.innerHTML = '';
        municipios.forEach((m) => { const o = document.createElement('option'); o.value = m; lista.appendChild(o); });
        ayuda.textContent = municipios.length
            ? municipios.length + ' municipios de ' + estado.value + '. Escribe para buscar.'
            : 'No se pudo cargar la lista: escribe el municipio a mano.';
    };

    const cargar = async (limpiar) => {
        if (limpiar) lugar.value = '';
        if (!estado.value) {
            lugar.disabled = true; lugar.placeholder = 'Primero elige el estado'; lista.innerHTML = '';
            ayuda.textContent = 'Escribe para buscar. Si no aparece, escríbelo tal cual.';
            return;
        }
        lugar.disabled = false; lugar.placeholder = 'Escribe o elige el municipio';
        if (!cache[estado.value]) {
            ayuda.textContent = 'Cargando municipios…';
            try {
                const r = await fetch(estado.dataset.municipiosUrl + '?estado=' + encodeURIComponent(estado.value), { headers: { Accept: 'application/json' } });
                cache[estado.value] = (await r.json()).municipios || [];
            } catch (e) { cache[estado.value] = []; }
        }
        pintar(cache[estado.value]);
        if (limpiar) lugar.focus();
    };

    estado.addEventListener('change', () => { cargar(true); document.getElementById('stepError')?.setAttribute('hidden', 'hidden'); });
    lugar.addEventListener('input', () => document.getElementById('stepError')?.setAttribute('hidden', 'hidden'));
    if (estado.value) cargar(false);
})();
</script>
<script>
(()=>{
  const byId=id=>document.getElementById(id);
  const money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(Number(n)||0);
  const amount=selector=>Number(document.querySelector(selector)?.value)||0;
  const getDays=()=>{const from=new Date(byId('fecha_ida')?.value||''),to=new Date(byId('fecha_regreso')?.value||'');if(Number.isNaN(from.getTime())||Number.isNaN(to.getTime()))return 0;return Math.max(1,Math.round((to-from)/86400000)+1)};
  const updateReview=()=>{
    const tolls=amount('[name="tolls"]'),fuel=amount('[name="fuel"]'),meals=amount('[name="meals"]'),lodging=amount('[data-extra-fields="lodging"] input.expense'),parking=amount('[data-extra-fields="parking"] input.expense'),taxi=amount('[data-extra-fields="taxi"] input.expense');
    const other=[...document.querySelectorAll('#otherRows .other-amount')].reduce((sum,input)=>sum+(Number(input.value)||0),0),fund=byId('fixedFund')?.checked?500:0;
    const rows=[['Casetas',tolls,'#1683f7',''],['Gasolina',fuel,'#f59e0b',''],['Comidas',meals,'#22c55e',`${Math.max(1,document.querySelectorAll('[data-user].selected').length)} personas · ${getDays()||1} días`],['Hospedaje',lodging,'#a855f7',''],['Estacionamiento',parking,'#f97316',''],['Taxi / Uber',taxi,'#14b8a6',''],['Otros gastos',other,'#64748b',''],['Fondo fijo de viaje',fund,'#94a3b8','']].filter(row=>row[1]>0);
    const spent=rows.reduce((sum,row)=>sum+row[1],0), total=spent, people=Math.max(1,document.querySelectorAll('[data-user].selected').length), days=getDays()||1;
    byId('reviewTotal').textContent=money(total);byId('reviewSpent').textContent=money(total);byId('reviewPerDay').textContent=money(total/(people*days));
    const place=[byId('place')?.value,byId('state')?.value].filter(Boolean).join(', ')||'Sin destino',start=byId('fecha_ida')?.value||'',end=byId('fecha_regreso')?.value||'';byId('reviewSubtitle').textContent=`${place} · ${start&&end?start+' → '+end:'Sin fechas'}`;
    byId('reviewMotive').textContent=byId('description')?.value||'Sin motivo';byId('reviewDuration').textContent=`${days} ${days===1?'día':'días'}`;byId('reviewTravelers').textContent=`${people} ${people===1?'persona':'personas'}`;byId('reviewVehicle').textContent=byId('vehicleName')?.value||'Sin vehículo';
    const breakdown=byId('reviewBreakdown'),bar=byId('reviewBar');breakdown.innerHTML='';bar.innerHTML='';rows.forEach(([name,value,color,meta])=>{const percent=total?Math.round(value/total*100):0;const row=document.createElement('div');row.className='trip-summary-row';row.innerHTML=`<div><span class="trip-summary-name"><i class="trip-summary-dot" style="background:${color}"></i>${name}</span>${meta?`<span class="trip-summary-meta">${meta}</span>`:''}</div><strong class="trip-summary-amount">${money(value)}<span class="trip-summary-percent">${percent}%</span></strong>`;breakdown.appendChild(row);const segment=document.createElement('span');segment.style=`flex:${value};background:${color}`;bar.appendChild(segment)});
    const moneyGiven=document.querySelector('[data-money].selected')?.dataset.money==='si',payer=byId('payer')?.value||'Sin responsable';byId('reviewMoneyStatus').textContent=moneyGiven?'Se entregó dinero':'No se entregó dinero';byId('reviewPayer').textContent=moneyGiven?`Pagó ${payer}`:'Sin entrega registrada';byId('reviewMoney').textContent=money(0);byId('reviewBalanceLabel').textContent=moneyGiven?'Saldo pendiente':'Se le debe al responsable';byId('reviewBalance').textContent=money(total);byId('reviewReimburse').textContent=money(total);byId('reimburseButton').hidden=!total;
  };
  document.querySelectorAll('input,select,[data-money],[data-toggle-expense]').forEach(el=>el.addEventListener('input',updateReview));document.querySelectorAll('select,[data-money],[data-toggle-expense],[data-motive],[data-user],[data-vehicle-id]').forEach(el=>el.addEventListener('change',updateReview));document.getElementById('next')?.addEventListener('click',()=>setTimeout(updateReview,0));document.getElementById('back')?.addEventListener('click',()=>setTimeout(updateReview,0));document.getElementById('copyWhatsApp')?.addEventListener('click',()=>{const text=`Viaje a ${byId('place')?.value||'sin destino'}\nTotal: ${byId('reviewTotal')?.textContent||'$0.00'}\n${byId('reviewBreakdown')?.innerText||''}`;navigator.clipboard?.writeText(text);});document.getElementById('showCopyText')?.addEventListener('click',()=>alert(`Resumen para compartir:\n\n${byId('reviewBreakdown')?.innerText||''}`));updateReview();
})();
</script>
<script>
(()=>{
  const start=document.getElementById('fecha_ida'),end=document.getElementById('fecha_regreso');
  if(!start||!end)return;
  let output=document.getElementById('tripDuration');
  if(!output){const card=document.querySelector('.trip-step[data-step="0"] .trip-card:nth-of-type(2)');if(!card)return;output=document.createElement('p');output.id='tripDuration';output.className='trip-help trip-duration';card.after(output)}
  const update=()=>{if(!start.value||!end.value){output.textContent='';return}const from=new Date(`${start.value}T00:00:00`),to=new Date(`${end.value}T00:00:00`),days=Math.max(1,Math.round((to-from)/86400000)+1);output.textContent=days===1?'1 día':`${days} días · ${days-1} ${days-1===1?'noche':'noches'}`};
  start.addEventListener('input',update);end.addEventListener('input',update);start.addEventListener('change',update);end.addEventListener('change',update);update();
})();
</script>
<script>
(()=>{
  const summary=document.getElementById('tripSummary'),start=document.getElementById('fecha_ida'),end=document.getElementById('fecha_regreso');
  if(!summary)return;
  const update=()=>{const people=Math.max(1,document.querySelectorAll('[data-user].selected').length),from=start?.value?new Date(`${start.value}T00:00:00`):null,to=end?.value?new Date(`${end.value}T00:00:00`):null,days=from&&to&&!Number.isNaN(from.getTime())&&!Number.isNaN(to.getTime())?Math.max(1,Math.round((to-from)/86400000)+1):1;summary.textContent=`${people} ${people===1?'persona':'personas'} · ${days} ${days===1?'d\u00eda':'d\u00edas'}`};
  document.querySelectorAll('[data-user]').forEach(button=>button.addEventListener('click',update));start?.addEventListener('change',update);end?.addEventListener('change',update);update();
})();
</script>
<script>
(()=>{
  const nights=document.querySelector('[data-extra-fields="lodging"] input[name="dias_hospedaje"]');
  const start=document.getElementById('fecha_ida'),end=document.getElementById('fecha_regreso');
  const syncNights=()=>{if(!nights||!start?.value||!end?.value)return;const from=new Date(`${start.value}T00:00:00`),to=new Date(`${end.value}T00:00:00`);if(Number.isNaN(from.getTime())||Number.isNaN(to.getTime()))return;nights.value=Math.max(0,Math.round((to-from)/86400000));nights.dispatchEvent(new Event('input',{bubbles:true}))};
  document.querySelectorAll('[data-toggle-expense="lodging"]').forEach(button=>button.addEventListener('click',()=>{if(button.dataset.value==='si')syncNights()}));
  start?.addEventListener('change',()=>{if(document.querySelector('[data-toggle-expense="lodging"].selected')?.dataset.value==='si')syncNights()});end?.addEventListener('change',()=>{if(document.querySelector('[data-toggle-expense="lodging"].selected')?.dataset.value==='si')syncNights()});
})();
</script>
<script>
(()=>{
  const button=document.getElementById('copyWhatsApp');if(!button)return;
  const money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(Number(n)||0);
  const value=selector=>Number(document.querySelector(selector)?.value)||0;
  const dateText=value=>value?new Intl.DateTimeFormat('es-MX',{day:'numeric',month:'long',year:'numeric'}).format(new Date(`${value}T00:00:00`)):'';
  const days=()=>{const from=document.getElementById('fecha_ida')?.value,to=document.getElementById('fecha_regreso')?.value;if(!from||!to)return 1;return Math.max(1,Math.round((new Date(`${to}T00:00:00`)-new Date(`${from}T00:00:00`))/86400000)+1)};
  const buildText=()=>{const place=document.getElementById('place')?.value||'Sin destino',state=document.getElementById('state')?.value||'',motive=document.getElementById('description')?.value||'Sin motivo',vehicle=document.getElementById('vehicleName')?.value||'Sin vehículo',people=[...document.querySelectorAll('[data-user].selected')].map(x=>x.dataset.user),count=Math.max(1,people.length),duration=days(),tolls=value('[name="tolls"]'),fuel=value('[name="fuel"]'),meals=value('[name="meals"]'),lodging=value('[data-extra-fields="lodging"] input.expense'),parking=value('[data-extra-fields="parking"] input.expense'),taxi=value('[data-extra-fields="taxi"] input.expense'),other=[...document.querySelectorAll('#otherRows .other-amount')].reduce((sum,input)=>sum+(Number(input.value)||0),0),fund=document.getElementById('fixedFund')?.checked?500:0,total=tolls+fuel+meals+lodging+parking+taxi+other+fund,payer=document.getElementById('payer')?.value||people[0]||'Sin responsable';let text=`*Viáticos · ${place}${state&&state!=='Se llena solo'?', '+state:''}*\n${motive} · ${duration} ${duration===1?'día':'días'} · ${vehicle}\nViajan: ${count} ${count===1?'persona':'personas'}${people.length?` (${people.join(', ')})`:''}\n\n`;const rows=[['Casetas',tolls,''],['Gasolina',fuel,''],['Comidas',meals,` (${count} ${count===1?'persona':'personas'} · ${duration} ${duration===1?'día':'días'})`],['Hospedaje',lodging,''],['Estacionamiento',parking,''],['Taxi / Uber',taxi,''],['Otros gastos',other,''],['Fondo fijo de viaje',fund,'']];rows.forEach(([name,amount,meta])=>{if(amount>0)text+=`• ${name}: ${money(amount)}${meta}\n`});text+=`\n*Total gastado: ${money(total)}*\nPor persona por día: ${money(total/(count*duration))}\n\n*Dinero del viaje*\n• No se entregó dinero. Pagó ${payer}.\n*Reembolsar ${money(total)} a ${payer}*\n\n— Grupo MediBuy`;return text};
  button.addEventListener('click',async()=>{const text=buildText();try{await navigator.clipboard.writeText(text)}catch(e){const area=document.createElement('textarea');area.value=text;document.body.appendChild(area);area.select();document.execCommand('copy');area.remove()}button.textContent='Copiado ✓';setTimeout(()=>button.textContent='Copiar para WhatsApp',2200)});
  document.getElementById('showCopyText')?.addEventListener('click',()=>alert(buildText()));
})();
</script>
<script>
(()=>{
  const card=document.querySelector('.trip-step[data-step="1"] .trip-card:nth-of-type(2)'),counter=card?.querySelector('.trip-counter'),payerField=document.getElementById('payer')?.closest('.trip-field');
  if(!card||!counter||!payerField)return;
  const payerLabel=payerField.querySelector('label'),payerSelect=document.getElementById('payer');
  const details=document.createElement('div');details.className='trip-money-details';details.hidden=true;details.innerHTML='<div class="trip-money-deliveries"></div><button type="button" class="trip-btn trip-money-add">+ Otra entrega</button><div class="trip-money-total">Total entregado: <span>$0.00</span></div>';
  counter.after(details);
  const deliveries=details.querySelector('.trip-money-deliveries'),totalLabel=details.querySelector('.trip-money-total span');
  const sourceOptions=['Elige','Dirección','Administración','Caja chica',...new Set([...payerSelect.options].map(option=>option.value).filter(Boolean))];
  const recipientOptions=[...payerSelect.options].map(option=>option.value).filter(Boolean);
  const makeSelect=(label,options,name)=>{const field=document.createElement('div');field.className='trip-field';const title=document.createElement('label');title.textContent=label;const select=document.createElement('select');select.name=name;options.forEach(option=>{const item=document.createElement('option');item.value=option;item.textContent=option;select.append(item)});field.append(title,select);return field};
  const addDelivery=()=>{const row=document.createElement('div');row.className='trip-money-delivery';const index=deliveries.children.length;const source=makeSelect('¿Quién lo dio?',sourceOptions,`money_deliveries[${index}][source]`),recipient=makeSelect('¿A quién?',recipientOptions,`money_deliveries[${index}][recipient]`),amountField=document.createElement('div');amountField.className='trip-field';amountField.innerHTML=`<label>¿Cuánto?</label><input type="number" min="0" step="0.01" name="money_deliveries[${index}][amount]" placeholder="$0.00">`;const remove=document.createElement('button');remove.type='button';remove.className='trip-btn';remove.textContent='×';remove.addEventListener('click',()=>{row.remove();update()});row.append(source,recipient,amountField,remove);deliveries.append(row);row.querySelectorAll('input,select').forEach(input=>input.addEventListener('input',update));update()};
  const total=()=>[...deliveries.querySelectorAll('input[type="number"]')].reduce((sum,input)=>sum+(Number(input.value)||0),0);
  const update=()=>{totalLabel.textContent=new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(total());window.dispatchEvent(new CustomEvent('money-deliveries-updated'))};
  const toggle=button=>{const yes=button.dataset.money==='si';details.hidden=!yes;document.querySelectorAll('[data-money]').forEach(item=>item.classList.toggle('selected',item===button));if(yes){if(!deliveries.children.length)addDelivery();payerLabel.textContent='Si no alcanza, ¿quién puso de su dinero?';details.append(payerField)}else{payerLabel.textContent='¿Quién pagó los gastos?';card.append(payerField)}window.dispatchEvent(new CustomEvent('money-deliveries-updated'))};
  document.querySelectorAll('[data-money]').forEach(button=>button.addEventListener('click',()=>toggle(button)));details.querySelector('.trip-money-add').addEventListener('click',addDelivery);
  window.addEventListener('money-deliveries-updated',()=>{const traveler=document.querySelector('[data-user].selected')?.dataset.user;if(!traveler)return;document.querySelectorAll('.trip-money-delivery select[name$="[recipient]"]').forEach(select=>{if(select.dataset.defaulted)return;if([...select.options].some(option=>option.value===traveler)){select.value=traveler;select.dataset.defaulted='1';}})});
  document.querySelector('[data-money].selected')?.click();
})();
</script>
<script>
(()=>{
  const money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(Number(n)||0),sumExpenses=()=>[...document.querySelectorAll('.expense')].reduce((sum,input)=>sum+(Number(input.value)||0),0)+(document.getElementById('fixedFund')?.checked?500:0),update=()=>{
    const yes=document.querySelector('[data-money].selected')?.dataset.money==='si',delivered=[...document.querySelectorAll('.trip-money-deliveries input[type="number"]')].reduce((sum,input)=>sum+(Number(input.value)||0),0),spent=sumExpenses(),recipient=document.querySelector('.trip-money-deliveries select[name$="[recipient]"]')?.value||document.getElementById('payer')?.value||'la persona responsable',difference=delivered-spent;
    if(!yes){document.getElementById('reviewMoneyStatus')?.replaceChildren(document.createTextNode('No se entregó dinero'));return}
    document.getElementById('reviewMoneyStatus').textContent=`Dinero entregado a ${recipient}`;document.getElementById('reviewPayer').textContent='Entregado para el viaje';document.getElementById('reviewMoney').textContent=money(delivered);document.getElementById('reviewSpent').textContent=money(spent);document.getElementById('reviewBalanceLabel').textContent=difference>=0?'Sobró':'Faltan';document.getElementById('reviewBalance').textContent=money(Math.abs(difference));const action=document.getElementById('reimburseButton');action.hidden=difference===0;action.innerHTML=difference>0?`${recipient} debe devolver <span id="reviewReimburse">${money(difference)}</span>`:`Faltan <span id="reviewReimburse">${money(Math.abs(difference))}</span>`;action.style.color=difference>0?'#58aaff':'#ffb21c';
  };
  window.addEventListener('money-deliveries-updated',update);document.getElementById('payer')?.addEventListener('change',update);document.getElementById('fixedFund')?.addEventListener('change',update);update();
})();
</script>
<script>
(()=>{
  const button=document.getElementById('copyWhatsApp');if(!button)return;const money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(Number(n)||0),amount=selector=>Number(document.querySelector(selector)?.value)||0,days=()=>{const a=document.getElementById('fecha_ida')?.value,b=document.getElementById('fecha_regreso')?.value;return a&&b?Math.max(1,Math.round((new Date(`${b}T00:00:00`)-new Date(`${a}T00:00:00`))/86400000)+1):1};
  button.addEventListener('click',async()=>{const people=[...document.querySelectorAll('[data-user].selected')].map(x=>x.dataset.user),count=Math.max(1,people.length),duration=days(),place=document.getElementById('place')?.value||'Sin destino',state=document.getElementById('state')?.value||'',motive=document.getElementById('description')?.value||'Sin motivo',vehicle=document.getElementById('vehicleName')?.value||'Sin vehículo',tolls=amount('[name="tolls"]'),fuel=amount('[name="fuel"]'),meals=amount('[name="meals"]'),lodging=amount('[data-extra-fields="lodging"] input.expense'),parking=amount('[data-extra-fields="parking"] input.expense'),taxi=amount('[data-extra-fields="taxi"] input.expense'),fund=document.getElementById('fixedFund')?.checked?500:0,total=tolls+fuel+meals+lodging+parking+taxi+fund,deliveries=[...document.querySelectorAll('.trip-money-delivery')].map(row=>({source:row.querySelector('select')?.value||'Sin origen',recipient:row.querySelectorAll('select')[1]?.value||'Sin destinatario',amount:Number(row.querySelector('input')?.value)||0})).filter(row=>row.amount>0),delivered=deliveries.reduce((sum,row)=>sum+row.amount,0),difference=delivered-total;let text=`*Viáticos · ${place}${state&&state!=='Se llena solo'?', '+state:''}*\n${motive} · ${duration} ${duration===1?'día':'días'} · ${vehicle}\nViajan: ${count} ${count===1?'persona':'personas'}${people.length?` (${people.join(', ')})`:''}\n\n`;[['Casetas',tolls],['Gasolina',fuel],['Comidas',meals],['Hospedaje',lodging],['Estacionamiento',parking],['Taxi / Uber',taxi],['Fondo fijo de viaje',fund]].forEach(([name,value])=>{if(value>0)text+=`• ${name}: ${money(value)}${name==='Comidas'?` (${count} ${count===1?'persona':'personas'} · ${duration} ${duration===1?'día':'días'})`:''}\n`});text+=`\n*Total gastado: ${money(total)}*\nPor persona por día: ${money(total/(count*duration))}\n\n*Dinero del viaje*\n`;if(delivered){deliveries.forEach(row=>text+=`• ${row.source} → ${row.recipient}: ${money(row.amount)}\n`);text+=`*Total entregado: ${money(delivered)}*\n${difference>=0?'Sobró':'Faltan'}: ${money(Math.abs(difference))}\n*${difference>=0?`${deliveries[0]?.recipient||'La persona responsable'} debe devolver ${money(difference)}`:`Faltan ${money(Math.abs(difference))}`}*`;}else{text+='• No se entregó dinero.\n*Reembolsar '+money(total)+'*'}text+='\n\n— Grupo MediBuy';try{await navigator.clipboard.writeText(text)}catch(e){const area=document.createElement('textarea');area.value=text;document.body.appendChild(area);area.select();document.execCommand('copy');area.remove()}button.textContent='Copiado ✓';setTimeout(()=>button.textContent='Copiar para WhatsApp',2200)});
})();
</script>
<script>
(()=>{
  const form=document.getElementById('tripForm');
  const state=document.getElementById('state');
  const payer=document.getElementById('payer');
  const fund=document.getElementById('fixedFund');
  const external=document.getElementById('externalCompanions');
  const moneyGiven=document.getElementById('moneyGiven');
  const additional=document.getElementById('additionalTotal');
  if(state)state.name='state';
  if(payer)payer.name='shortfall_payer';
  if(fund){fund.name='fixed_fund';fund.value='500';}
  document.querySelector('[data-extra-fields="parking"] input')?.setAttribute('name','parking');
  document.querySelector('[data-extra-fields="taxi"] input')?.setAttribute('name','taxi');
  document.querySelectorAll('[data-external]').forEach(button=>button.addEventListener('click',()=>{if(external)external.value=document.getElementById('externalCount')?.textContent||'0';}));
  const syncTotals=()=>{
    if(moneyGiven)moneyGiven.value=document.querySelector('[data-money].selected')?.dataset.money==='si'?'1':'0';
    if(additional)additional.value=[...document.querySelectorAll('#otherRows .other-amount')].reduce((sum,input)=>sum+(Number(input.value)||0),0).toFixed(2);
    if(external)external.value=document.getElementById('externalCount')?.textContent||'0';
  };
  form?.addEventListener('submit',syncTotals);
  document.querySelectorAll('[data-money],[data-toggle-expense],#fixedFund').forEach(element=>element.addEventListener('change',syncTotals));
  document.addEventListener('input',event=>{if(event.target.matches('.other-amount'))syncTotals();});
  syncTotals();
})();
</script>
<script>
(() => {
  const money = n => new Intl.NumberFormat('es-MX', {style:'currency', currency:'MXN'}).format(Number(n) || 0);
  const syncMoneyReview = () => {
    const yes = document.querySelector('[data-money].selected')?.dataset.money === 'si';
    const spent = [...document.querySelectorAll('.expense')].reduce((sum, input) => sum + (Number(input.value) || 0), 0) + (document.getElementById('fixedFund')?.checked ? 500 : 0);
    const row = document.querySelector('.trip-money-delivery');
    const source = row?.querySelector('select[name$="[source]"]')?.value || '';
    const recipient = row?.querySelector('select[name$="[recipient]"]')?.value || document.getElementById('payer')?.value || 'la persona responsable';
    const delivered = [...document.querySelectorAll('.trip-money-delivery input[type="number"]')].reduce((sum, input) => sum + (Number(input.value) || 0), 0);
    const status = document.getElementById('reviewMoneyStatus');
    const payer = document.getElementById('reviewPayer');
    const amount = document.getElementById('reviewMoney');
    const label = document.getElementById('reviewBalanceLabel');
    const balance = document.getElementById('reviewBalance');
    const action = document.getElementById('reimburseButton');
    if (!status || !payer || !amount || !label || !balance || !action) return;
    if (!yes) {
      status.textContent = 'No se entregó dinero';
      payer.textContent = 'Sin entrega registrada';
      amount.textContent = money(0);
      label.textContent = 'Se le debe al responsable';
      balance.textContent = money(spent);
      action.hidden = !spent;
      action.innerHTML = `Reembolsar <span id="reviewReimburse">${money(spent)}</span>`;
      return;
    }
    const difference = delivered - spent;
    status.textContent = source ? `${source} → ${recipient}` : `Dinero entregado a ${recipient}`;
    payer.textContent = 'Entregó';
    amount.textContent = money(delivered);
    label.textContent = difference >= 0 ? 'Sobró' : `Se le debe a ${recipient}`;
    balance.textContent = money(Math.abs(difference));
    action.hidden = Math.abs(difference) < 0.01;
    action.innerHTML = difference >= 0
      ? `${recipient} debe devolver <span id="reviewReimburse">${money(difference)}</span>`
      : `Reembolsar <span id="reviewReimburse">${money(Math.abs(difference))}</span> a ${recipient}`;
    action.style.color = difference >= 0 ? '#58aaff' : '#ffb21c';
  };
  window.addEventListener('money-deliveries-updated', syncMoneyReview);
  document.getElementById('next')?.addEventListener('click', () => setTimeout(syncMoneyReview, 0));
  document.getElementById('back')?.addEventListener('click', () => setTimeout(syncMoneyReview, 0));
  syncMoneyReview();
})();
</script>
@endsection
