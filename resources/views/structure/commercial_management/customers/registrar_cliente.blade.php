@extends('layouts.dashboard')
@section('title', 'Registrar Cliente')
@section('page-title', 'Registrar Cliente')

@section('content')
    <form method="POST" action="{{ route('commercial.clientes.store') }}" class="cliente-register-form">
        @csrf
        <input type="hidden" name="return_to" value="{{ $returnTo ?? '' }}">

        <section class="cliente-panel cliente-type-panel">
            <div class="cliente-type-intro">
                <span class="cliente-panel-icon cliente-panel-icon--people"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c.5-3.2 2.4-5 5.5-5s5 1.8 5.5 5"/><path d="M16 5.5a3 3 0 0 1 0 5.9M16 15c2.7.2 4.3 1.9 4.6 4"/></svg></span>
                <div><h2>¿Cliente o prospecto?</h2><p>Define si es un cliente activo o un prospecto para programar su seguimiento.</p></div>
            </div>
            <div class="et-opciones cliente-type-options">
                <label class="et-opcion"><input type="radio" name="etapa" value="cliente" @checked(old('etapa', 'cliente') === 'cliente')><span class="cliente-option-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20c.5-3 2.5-5 6-5s5.5 2 6 5"/><path d="M17 11h4m-2-2v4"/></svg></span><span><b>Cliente</b><small>Ya compra o va a comprar ahora.</small></span><span class="cliente-option-check">✓</span></label>
                <label class="et-opcion"><input type="radio" name="etapa" value="prospecto" @checked(old('etapa') === 'prospecto')><span class="cliente-option-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 8 3-3a3 3 0 0 1 4 0l1 1a3 3 0 0 1 0 4l-2 2"/><path d="m16 16-3 3a3 3 0 0 1-4 0l-1-1a3 3 0 0 1 0-4l2-2"/><path d="m9 15 6-6"/></svg></span><span><b>Prospecto</b><small>Interesado; hay que darle seguimiento.</small></span><span class="cliente-option-radio"></span></label>
            </div>
        </section>

        <section class="cliente-panel">
            <div class="cliente-section-heading"><span class="cliente-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5 20c.7-3.3 3-5 7-5s6.3 1.7 7 5"/></svg></span><div><h3>Datos personales</h3><p>Información básica para identificar y contactar al cliente.</p></div></div>
            <div class="cliente-grid cliente-grid--3">
                <x-ui.form-group label="Nombre *" name="nombre" placeholder="Ingrese el nombre" :required="true" />
                <x-ui.form-group label="Apellido *" name="apellido" placeholder="Ingrese el apellido" :required="true" />
                <x-ui.form-group label="Teléfono *" name="telefono" type="tel" placeholder="10 dígitos" inputmode="numeric" maxlength="10" autocomplete="tel-national" :required="true" />
                @include('structure.commercial_management.customers._telefono_10')
                <x-ui.form-group label="RFC" name="rfc" placeholder="Ingrese el RFC (opcional)" maxlength="13" />
                <x-ui.form-group label="Correo (Gmail)" name="gmail" type="email" placeholder="Ingrese el correo" />
            </div>
        </section>

        <section class="cliente-panel cliente-followup-panel" id="etSeguimiento">
            <div class="cliente-section-heading"><span class="cliente-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4m8-4v4M4 10h16"/><path d="M8 14h3m-3 3h6"/></svg></span><div><h3>Seguimiento</h3><p>Programa una actividad para no perder la oportunidad.</p></div></div>
            <div class="cliente-grid cliente-grid--3">
                <x-ui.form-group for="seguimiento_tipo" label="¿Qué hay que hacer?"><select id="seguimiento_tipo" name="seguimiento_tipo"><option value="">Sin seguimiento por ahora</option>@foreach (\App\Models\ClienteSeguimiento::TIPOS as $valor => $texto)<option value="{{ $valor }}" @selected(old('seguimiento_tipo') === $valor)>{{ $texto }}</option>@endforeach</select></x-ui.form-group>
                <x-ui.form-group for="seguimiento_fecha" label="Cuándo"><input type="date" id="seguimiento_fecha" name="seguimiento_fecha" value="{{ old('seguimiento_fecha') }}" min="{{ \App\Models\ClienteSeguimiento::hoy()->toDateString() }}"></x-ui.form-group>
                <x-ui.form-group for="seguimiento_hora" label="Hora (opcional)"><input type="time" id="seguimiento_hora" name="seguimiento_hora" value="{{ old('seguimiento_hora') }}"></x-ui.form-group>
                <x-ui.form-group for="seguimiento_prioridad" label="Prioridad"><select id="seguimiento_prioridad" name="seguimiento_prioridad">@foreach (\App\Models\ClienteSeguimiento::PRIORIDADES as $valor => $texto)<option value="{{ $valor }}" @selected(old('seguimiento_prioridad', 'normal') === $valor)>{{ $texto }}</option>@endforeach</select></x-ui.form-group>
                <div class="cliente-field-span-2"><x-ui.form-group for="seguimiento_nota" label="Nota del seguimiento"><input type="text" id="seguimiento_nota" name="seguimiento_nota" maxlength="500" value="{{ old('seguimiento_nota') }}" placeholder="Ej. quiere cotización de torre de endoscopia en un mes, llamar después de su congreso..."></x-ui.form-group></div>
            </div>
            <small class="cliente-helper">Aparece en tu agenda. Sin hora se avisa ese día; con hora, antes de la cita.</small>
        </section>

        <section class="cliente-panel">
            <div class="cliente-section-heading"><span class="cliente-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h5"/><circle cx="17" cy="17" r="3"/></svg></span><div><h3>Información comercial</h3><p>Relaciona al cliente con el asesor, su interés y su origen.</p></div></div>
            <div class="cliente-grid cliente-grid--3">
                <x-ui.form-group for="asesor" label="Asesor de Ventas"><input id="asesor" type="text" value="{{ auth()->user()?->name }}" readonly /></x-ui.form-group>
                <x-ui.form-group for="categoria_id" label="Tipo de equipo"><select id="categoria_id" name="categoria_id"><option value="" @selected(! old('categoria_id'))>Sin tipo de equipo</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('categoria_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></x-ui.form-group>
                <x-ui.form-group for="congreso_id" label="Congreso conocido"><select id="congreso_id" name="congreso_id"><option value="" @selected(! old('congreso_id'))>Sin congreso</option>@foreach ($congresses as $congress)<option value="{{ $congress->id }}" @selected(old('congreso_id') == $congress->id)>{{ $congress->nombre }}</option>@endforeach</select></x-ui.form-group>
                <div class="cliente-field-span-2"><x-ui.form-group for="como_conocio" label="¿Cómo conoció al cliente?"><input id="como_conocio" type="text" name="como_conocio" value="{{ old('como_conocio') }}" placeholder="Ej. recomendación, redes sociales, llamada... (solo si no fue en un congreso)" {{ old('congreso_id') ? 'disabled' : '' }}><small class="cliente-helper">Solo aplica si no eligió un congreso.</small></x-ui.form-group></div>
                <x-ui.form-group for="recibe_promocion" label="¿Recibe promoción?"><input type="hidden" name="recibe_promocion" value="0"><label class="ui-switch"><input type="checkbox" id="recibe_promocion" name="recibe_promocion" value="1" @checked(old('recibe_promocion') == '1' || old('recibe_promocion') === true)><span class="slider"></span></label></x-ui.form-group>
            </div>
        </section>

        <section class="cliente-panel">
            <div class="cliente-section-heading"><span class="cliente-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.3"/></svg></span><div><h3>Dirección</h3><p>Ubicación del cliente para entregas y visitas.</p></div></div>
            @include('structure.commercial_management.customers._direccion')
        </section>

        <section class="cliente-panel">
            <div class="cliente-section-heading"><span class="cliente-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><div><h3>Información adicional</h3><p>Agrega cualquier detalle útil para futuras interacciones.</p></div></div>
            <x-ui.form-group label="Comentarios" for="comentarios"><textarea id="comentarios" name="comentarios" rows="4" placeholder="Comentarios">{{ old('comentarios') }}</textarea></x-ui.form-group>
        </section>

        <div class="page-foot cliente-actions">
            @if(!empty($returnTo))<a href="{{ $returnTo }}" class="btn btn--ghost">Cancelar</a>@endif
            <x-ui.button>Guardar Cliente</x-ui.button>
        </div>
    </form>

    @include('structure.commercial_management.customers._modal_duplicado')

    <style>
        .cliente-register-form{display:grid;gap:12px;max-width:100%}.cliente-panel{padding:15px 18px;border:1px solid color-mix(in srgb,var(--primary) 42%,var(--border));border-radius:12px;background:linear-gradient(135deg,color-mix(in srgb,var(--primary) 10%,var(--surface)),var(--surface));box-shadow:0 7px 20px rgba(2,12,32,.12)}.cliente-type-panel{display:grid;grid-template-columns:minmax(260px,.9fr) minmax(420px,1.6fr);align-items:center;gap:20px}.cliente-type-intro,.cliente-section-heading{display:flex;align-items:center;gap:11px;min-width:0}.cliente-section-heading{margin-bottom:13px}.cliente-section-heading h3,.cliente-type-intro h2{margin:0;color:var(--text);font-size:16px;line-height:1.2}.cliente-type-intro h2{font-size:17px}.cliente-section-heading p,.cliente-type-intro p{margin:3px 0 0;color:var(--muted);font-size:12.5px;line-height:1.35}.cliente-panel-icon{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border:1px solid color-mix(in srgb,var(--primary) 70%,var(--border));border-radius:10px;color:#70b8ff;background:color-mix(in srgb,var(--primary) 22%,transparent)}.cliente-panel-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.cliente-panel-icon--people{flex-basis:42px;width:42px;height:42px;border-radius:13px}.cliente-panel-icon--people svg{width:27px;height:27px}.cliente-grid{display:grid;gap:10px 18px;min-width:0}.cliente-grid--3{grid-template-columns:repeat(3,minmax(0,1fr))}.cliente-field-span-2{grid-column:span 2;min-width:0}.cliente-helper{display:block;margin-top:5px;color:var(--muted);font-size:11px;line-height:1.35}.cliente-type-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.et-opcion{position:relative;display:flex;align-items:center;gap:8px;min-height:52px;padding:8px 11px;border:1px solid var(--border);border-radius:9px;background:color-mix(in srgb,var(--surface) 70%,transparent);cursor:pointer}.et-opcion input{position:absolute;opacity:0;pointer-events:none}.et-opcion:has(input:checked){border-color:#079bff;background:linear-gradient(110deg,color-mix(in srgb,var(--primary) 24%,var(--surface)),var(--surface));box-shadow:0 0 0 1px color-mix(in srgb,var(--primary) 55%,transparent)}.et-opcion b{display:block;font-size:12px;color:var(--text)}.et-opcion small{display:block;color:var(--muted);font-size:10px;line-height:1.2;margin-top:2px}.cliente-option-icon{display:grid;place-items:center;flex:0 0 24px;color:#55b3ff}.cliente-option-icon svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}.cliente-option-check,.cliente-option-radio{margin-left:auto;display:grid;place-items:center;width:15px;height:15px;border:1px solid #a8c0dc;border-radius:50%;color:#fff;font-size:10px}.cliente-option-check{background:#168eff;border:0}.et-opcion:not(:has(input:checked)) .cliente-option-check{display:none}.et-opcion:has(input:checked) .cliente-option-radio{display:none}.ui-switch{position:relative;display:inline-block;width:44px;height:23px}.ui-switch input{opacity:0;width:0;height:0}.ui-switch .slider{position:absolute;inset:0;cursor:pointer;background:#71829c;border-radius:23px;transition:.2s}.ui-switch .slider:before{content:"";position:absolute;width:19px;height:19px;left:2px;bottom:2px;background:#fff;border-radius:50%;transition:.2s}.ui-switch input:checked+.slider{background:#1597ff}.ui-switch input:checked+.slider:before{transform:translateX(21px)}.cliente-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:2px}
        @media (max-width:900px){.cliente-type-panel{grid-template-columns:1fr;gap:12px}.cliente-grid--3{grid-template-columns:repeat(2,minmax(0,1fr))}.cliente-field-span-2{grid-column:1/-1}}@media (max-width:600px){.cliente-panel{padding:13px}.cliente-type-options,.cliente-grid--3{grid-template-columns:1fr}.cliente-field-span-2{grid-column:auto}.cliente-section-heading p,.cliente-type-intro p{font-size:11.5px}.cliente-actions{justify-content:stretch}.cliente-actions>*{flex:1;text-align:center}}
    </style>
    <script>
        document.addEventListener('DOMContentLoaded',function(){const c=document.getElementById('congreso_id'),n=document.getElementById('como_conocio');if(c&&n){const s=()=>{const h=!!c.value;n.disabled=h;if(h)n.value=''};c.addEventListener('change',s);s()}const t=document.getElementById('seguimiento_tipo'),f=document.getElementById('seguimiento_fecha');if(t&&f){const s=()=>{f.required=!!t.value};t.addEventListener('change',s);s()}});
    </script>
@endsection
