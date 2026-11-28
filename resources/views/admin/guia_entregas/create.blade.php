{{-- Alta y edición de una entrega de guía (con $guia es edición). --}}
@php
    $guia = $guia ?? null;
    $editando = (bool) $guia;
    $seriesIniciales = $guia
        ? $guia->seriales->map(fn ($s) => ['id' => (string) $s->id, 'serie' => $s->no_serie])->values()
        : collect();
@endphp
@extends('layouts.dashboard')
@section('title', $editando ? 'Editar entrega '.$guia->numero_rastreo : 'Nueva entrega de guía')
@section('page-title', 'Entrega de guía')
@section('page-sub', $editando ? 'Corrige los datos de la entrega' : 'Completa la información y captura la firma')

@push('head')
<style>
    .ge-form-page{max-width:920px;padding-bottom:70px}.ge-form-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}.ge-form-head h1{margin:0;color:var(--text);font-size:25px}.ge-back{color:var(--primary);text-decoration:none;font-weight:800}.ge-form{display:grid;grid-template-columns:1fr 1fr;gap:16px;background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:22px}.ge-field{display:flex;flex-direction:column;gap:6px}.ge-field.full{grid-column:1/-1}.ge-field label{color:var(--text);font-size:13px;font-weight:800}.ge-field input,.ge-field textarea{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid var(--border);border-radius:8px;background:var(--surface-2);color:var(--text);font:inherit}.ge-field textarea{min-height:90px;resize:vertical}.ge-help{color:var(--muted);font-size:12px}.ge-error{color:var(--danger);font-size:12px}.ge-results{display:flex;flex-direction:column;gap:5px;margin-top:4px}.ge-result{padding:9px 10px;border:1px solid var(--border);border-radius:7px;background:var(--surface-2);color:var(--text);cursor:pointer;text-align:left;font:inherit}.ge-result:hover{border-color:var(--primary)}.ge-selected{display:flex;flex-wrap:wrap;gap:6px;margin-top:7px}.ge-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:7px;background:var(--primary-soft);color:var(--text);font-size:12px}.ge-chip button{border:0;background:transparent;color:var(--muted);cursor:pointer}.ge-sign{height:170px;border:1px dashed var(--border);border-radius:8px;background:var(--surface-2);touch-action:none}.ge-actual{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.ge-actual img{max-width:160px;max-height:90px;border-radius:7px;border:1px solid var(--border);background:#fff}.ge-check{display:inline-flex;align-items:center;gap:6px;color:var(--muted);font-size:13px;font-weight:500 !important;cursor:pointer}.ge-check input{width:auto}.ge-actions{grid-column:1/-1;display:flex;justify-content:flex-end;align-items:center;gap:10px;margin-top:4px}.ge-btn{border:0;border-radius:8px;padding:12px 18px;background:var(--primary);color:#fff;font:inherit;font-weight:800;cursor:pointer}.ge-clear{border:1px solid var(--border);border-radius:8px;background:transparent;color:var(--text);padding:10px 14px;font:inherit;cursor:pointer}@media(max-width:700px){.ge-form{grid-template-columns:1fr}.ge-field.full,.ge-actions{grid-column:auto}.ge-form-head{align-items:flex-start;gap:10px;flex-direction:column}}
</style>
@endpush

@section('content')
<section class="ge-form-page"><div class="ge-form-head"><h1>{{ $editando ? 'Editar entrega '.$guia->numero_rastreo : 'Entrega de guía' }}</h1><a class="ge-back" href="{{ $editando ? route('admin.guia_entregas.show', $guia) : route('admin.guia_entregas.index') }}">← Regresar</a></div>
<form class="ge-form" method="POST" action="{{ $editando ? route('admin.guia_entregas.update', $guia) : route('admin.guia_entregas.store') }}" enctype="multipart/form-data">@csrf
    @if ($editando) @method('PUT') @endif
    <div class="ge-field"><label for="numero_rastreo">Número de rastreo *</label><input id="numero_rastreo" name="numero_rastreo" value="{{ old('numero_rastreo', $guia?->numero_rastreo) }}" required>@error('numero_rastreo')<small class="ge-error">{{ $message }}</small>@enderror</div>
    <div class="ge-field"><label for="fecha_entrega">Fecha *</label><input id="fecha_entrega" type="date" name="fecha_entrega" value="{{ old('fecha_entrega', $guia?->fecha_entrega?->toDateString() ?? today()->toDateString()) }}" required></div>
    <div class="ge-field"><label for="peso_total">Peso total (kg)</label><input id="peso_total" type="number" step="0.01" min="0" name="peso_total" value="{{ old('peso_total', $guia?->peso_total) }}"></div>
    <div class="ge-field"><label for="contenido">Contenido del paquete</label><textarea id="contenido" name="contenido">{{ old('contenido', $guia?->contenido) }}</textarea></div>
    <div class="ge-field full"><label for="serie_busqueda">Buscar número de serie</label><input id="serie_busqueda" autocomplete="off" placeholder="Escribe serie, código, marca o modelo…"><div class="ge-help">Selecciona uno o varios equipos registrados en Inventario.</div><div id="serie_resultados" class="ge-results"></div><div id="serie_seleccionadas" class="ge-selected"></div></div>
    <div class="ge-field"><label for="destinatario">Destinatario</label><input id="destinatario" name="destinatario" value="{{ old('destinatario', $guia?->destinatario) }}"></div>
    <div class="ge-field"><label for="entregado_por">Entregado por</label><input id="entregado_por" name="entregado_por" value="{{ old('entregado_por', $guia?->entregado_por ?? auth()->user()->name) }}"></div>
    <div class="ge-field full"><label for="observaciones">Observaciones adicionales</label><textarea id="observaciones" name="observaciones">{{ old('observaciones', $guia?->observaciones) }}</textarea></div>
    <div class="ge-field">
        <label for="foto">Fotografía</label>
        @if ($editando && $guia->fotoUrl())
            <div class="ge-actual"><img src="{{ $guia->fotoUrl() }}" alt="Foto actual"><label class="ge-check"><input type="checkbox" name="quitar_foto" value="1"> Quitar foto</label></div>
            <span class="ge-help">Elige otra para reemplazarla.</span>
        @endif
        <input id="foto" type="file" name="foto" accept="image/*">
    </div>
    <div class="ge-field">
        <label>Firma digital</label>
        @if ($editando && $guia->firmaUrl())
            <div class="ge-actual"><img src="{{ $guia->firmaUrl() }}" alt="Firma actual"></div>
            <span class="ge-help">Se conserva esta firma. Dibuja abajo solo si quieres reemplazarla.</span>
        @endif
        <canvas id="firma" class="ge-sign"></canvas><button class="ge-clear" type="button" id="limpiarFirma">Limpiar firma</button><input type="hidden" name="firma" id="firmaData">
    </div>
    <div class="ge-actions"><a class="ge-back" href="{{ $editando ? route('admin.guia_entregas.show', $guia) : route('admin.guia_entregas.index') }}">Cancelar</a><button class="ge-btn" type="submit">{{ $editando ? 'Guardar cambios' : 'Registrar entrega' }}</button></div>
</form></section>
<script>
const q=document.getElementById('serie_busqueda'), results=document.getElementById('serie_resultados'), selected=document.getElementById('serie_seleccionadas'), chosen=new Map();
@json($seriesIniciales).forEach(x=>chosen.set(String(x.id),x));
function drawSelected(){selected.innerHTML='';chosen.forEach((x,id)=>{const chip=document.createElement('span');chip.className='ge-chip';chip.innerHTML=`${x.serie}<button type="button" aria-label="Quitar">×</button><input type="hidden" name="serial_ids[]" value="${id}">`;chip.querySelector('button').onclick=()=>{chosen.delete(id);drawSelected()};selected.appendChild(chip)})}
drawSelected();
let timer; q.addEventListener('input',()=>{clearTimeout(timer);const term=q.value.trim();if(term.length<2){results.innerHTML='';return}timer=setTimeout(async()=>{const r=await fetch(`{{ route('admin.guia_entregas.search_seriales') }}?q=${encodeURIComponent(term)}`,{headers:{Accept:'application/json'}});const data=await r.json();results.innerHTML='';data.forEach(x=>{const b=document.createElement('button');b.type='button';b.className='ge-result';b.textContent=`${x.serie} · ${x.equipo||x.codigo||'Equipo'}`;b.onclick=()=>{chosen.set(String(x.id),x);drawSelected();results.innerHTML='';q.value=''};results.appendChild(b)})},250)});
// Solo se manda la firma si alguien dibujó: antes se guardaba una firma en blanco.
const canvas=document.getElementById('firma'),ctx=canvas.getContext('2d');let firmado=false;function resize(){const r=canvas.getBoundingClientRect(),d=devicePixelRatio||1;canvas.width=r.width*d;canvas.height=r.height*d;ctx.scale(d,d);ctx.lineWidth=2;ctx.lineCap='round';ctx.strokeStyle='#2563eb'}resize();addEventListener('resize',resize);let drawing=false,last;function point(e){const r=canvas.getBoundingClientRect();return{x:e.clientX-r.left,y:e.clientY-r.top}}canvas.onpointerdown=e=>{drawing=true;last=point(e);canvas.setPointerCapture(e.pointerId)};canvas.onpointermove=e=>{if(!drawing)return;const p=point(e);ctx.beginPath();ctx.moveTo(last.x,last.y);ctx.lineTo(p.x,p.y);ctx.stroke();last=p;firmado=true};canvas.onpointerup=()=>drawing=false;canvas.onpointercancel=()=>drawing=false;document.getElementById('limpiarFirma').onclick=()=>{ctx.clearRect(0,0,canvas.width,canvas.height);firmado=false};document.querySelector('form.ge-form').addEventListener('submit',()=>{document.getElementById('firmaData').value=firmado?canvas.toDataURL('image/png'):''});
</script>
@endsection
