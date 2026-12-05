{{-- Menú de acciones (tres puntos). Uso: <x-erp.menu> ...items... </x-erp.menu> --}}
<div {{ $attributes->merge(['class' => 'erp-menu']) }}>
    <button type="button" class="erp-kebab" aria-label="Acciones" aria-haspopup="true">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.9"/><circle cx="12" cy="12" r="1.9"/><circle cx="19" cy="12" r="1.9"/></svg>
    </button>
    <div class="erp-menu-panel">
        {{ $slot }}
    </div>
</div>
