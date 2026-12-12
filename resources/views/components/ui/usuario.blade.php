@props(['u' => null, 'vacio' => '—', 'tam' => 'sm', 'sinNombre' => false])
{{-- Foto (o iniciales) + nombre de un usuario del sistema. Uso: <x-ui.usuario :u="$venta->seller" vacio="Sin vendedor" /> --}}
@php
    $__esUser = $u instanceof \App\Models\User;
    $__nombre = $u?->name ?? null;
    $__url = $__esUser ? $u->avatarUrl() : null;
    $__ini = $__nombre ? mb_strtoupper(collect(preg_split('/\s+/', trim($__nombre)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) : '';
@endphp
@if ($__nombre)
<span {{ $attributes->merge(['class' => 'usr usr--'.$tam]) }}><span class="usr-av" aria-hidden="true">@if ($__url)<img src="{{ $__url }}" alt="" loading="lazy" style="object-position: {{ $u->avatarFoco() }}" onerror="this.remove()">@endif<i>{{ $__ini }}</i></span>@unless ($sinNombre)<span class="usr-n">{{ $__nombre }}</span>@endunless</span>@else{{ $vacio }}@endif
