@php
    $__u = $u ?? null;
    $__ini = $__u ? collect(preg_split('/\s+/', trim($__u->name)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') : '?';
    $__url = $__u?->avatarUrl();
@endphp
<span class="es-av {{ $clase ?? '' }}" title="{{ $__u?->name }}">@if ($__url)<img src="{{ $__url }}" alt="" style="object-position: {{ $__u->avatarFoco() }}" loading="lazy">@else{{ mb_strtoupper($__ini) }}@endif</span>
