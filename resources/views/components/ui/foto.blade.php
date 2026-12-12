@props(['u' => null])
{{-- Solo la foto del usuario, encima de un círculo de iniciales que ya existe (el contenedor lleva la clase "uf"). --}}
@if ($u instanceof \App\Models\User && ($__url = $u->avatarUrl()))<img class="uf-img" src="{{ $__url }}" alt="" loading="lazy" style="object-position: {{ $u->avatarFoco() }}" onerror="this.remove()">@endif
