@extends('structure.Configuracion.layout')

@section('title', 'Refacciones')
@section('page-title', 'Refacciones')

@section('configuracion_content')
    {{-- Acciones de la pantalla: el titulo lo pinta la barra superior del layout --}}
    <div class="content-actions">
        <a href="{{ route('configuracion.refaciones.create') }}" class="btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Agregar refacción
        </a>
    </div>

    @php
        $pctSubtipos = \App\Support\KpiSerie::pct($totalSubtypes, $totalSubtiposCatalogo);
        $pctCompatibles = \App\Support\KpiSerie::pct($totalCompatible, $totalRefacciones);
    @endphp
    {{-- Métricas del catálogo: informativas, con gráficas de los datos reales. --}}
    <div class="kpi-row">
        <x-ui.kpi :value="number_format($totalRefacciones)" label="Refacciones registradas" color="blue" grafica="linea" :serie="$serieRefacciones">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9 9h6v6H9z"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="number_format($totalSubtypes)" :label="'Subtipos usados · '.$pctSubtipos.'% del catálogo'" color="blue" grafica="dona" :pct="$pctSubtipos" :leyenda-num="$totalSubtiposCatalogo" leyenda="en catálogo">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M3 12h18"/><path d="M3 18h18"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="number_format($totalStock)" label="Stock total · por mes de alta" color="green" grafica="barras" :serie="$serieStock">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></x-slot:icon>
        </x-ui.kpi>
        <x-ui.kpi :value="number_format($totalCompatible)" :label="'Con compatibilidad · '.$pctCompatibles.'%'" color="amber" grafica="dona" :pct="$pctCompatibles" :leyenda-num="$totalRefacciones" leyenda="refacciones">
            <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg></x-slot:icon>
        </x-ui.kpi>
    </div>

    <div class="catalog-card">
        <div class="toolbar" style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:18px;">
            <div class="search-box" style="flex:1; min-width:260px;">
                <svg class="search-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="text" placeholder="Buscar refacción..." readonly>
            </div>
        </div>

        <div class="table-wrap">
            <table class="equipment-table">
                <thead>
                    <tr>
                        <th>SUBTIPO</th>
                        <th>NOMBRE</th>
                        <th>DESCRIPCIÓN</th>
                        <th>STOCK</th>
                        <th>COMPATIBLE CON</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($refacciones as $refaccion)
                        <tr>
                            <td>
                                <div class="type-name">{{ $refaccion->subtype }}</div>
                            </td>
                            <td>
                                <div class="type-name">{{ $refaccion->name }}</div>
                            </td>
                            <td>
                                <div class="type-desc">{{ $refaccion->description ?? 'Sin descripción' }}</div>
                            </td>
                            <td>
                                <div class="type-name">{{ number_format($refaccion->stock) }}</div>
                            </td>
                            <td>
                                <div class="type-desc">{{ $refaccion->compatible_with ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="congress-menu">
                                    <button type="button" class="congress-menu-trigger" aria-label="Acciones de la refacción" aria-expanded="false">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>
                                    </button>
                                    <div class="congress-menu-dropdown">
                                        <a href="#" class="congress-menu-item" title="Ver" aria-label="Ver refacción" style="text-decoration:none;">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>Ver</span>
                                        </a>
                                        <a href="#" class="congress-menu-item" title="Editar" aria-label="Editar refacción" style="text-decoration:none;">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            <span>Editar</span>
                                        </a>
                                        <form method="POST" action="{{ route('configuracion.refaciones.destroy', $refaccion) }}" style="display:contents;" data-confirm="¿Estás seguro de eliminar esta refacción?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="congress-menu-item danger" title="Eliminar" aria-label="Eliminar refacción" style="width:100%; text-align:left; background:transparent; border:none; cursor:pointer;">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M10 11v6M14 11v6"/></svg>
                                                <span>Eliminar</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-cell">No hay refacciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($refacciones->hasPages())
            <div style="margin-top:18px; display:flex; justify-content:flex-end;">
                {{ $refacciones->links('vendor.pagination.default') }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var menus = document.querySelectorAll('.congress-menu');
        menus.forEach(function (menu) {
            menu._dd = menu.querySelector('.congress-menu-dropdown');
        });

        function closeMenu(menu) {
            var trigger = menu.querySelector('.congress-menu-trigger');
            var dd = menu._dd;
            if (dd && dd.parentNode !== menu) menu.appendChild(dd);
            if (dd) dd.removeAttribute('style');
            menu.classList.remove('open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        function openMenu(menu, trigger) {
            var dd = menu._dd;
            menus.forEach(function (m) {
                if (m !== menu && m.classList.contains('open')) closeMenu(m);
            });

            document.body.appendChild(dd);
            var rect = trigger.getBoundingClientRect();
            var w = 140;
            var left = rect.left;
            if (left + w > window.innerWidth - 8) {
                left = Math.max(8, window.innerWidth - w - 8);
            }
            dd.style.display = 'flex';
            dd.style.position = 'fixed';
            dd.style.zIndex = '9999';
            dd.style.top = (rect.bottom + 4) + 'px';
            dd.style.left = left + 'px';
            dd.style.right = 'auto';

            menu.classList.add('open');
            trigger.setAttribute('aria-expanded', 'true');
        }

        menus.forEach(function (menu) {
            var trigger = menu.querySelector('.congress-menu-trigger');
            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                if (menu.classList.contains('open')) closeMenu(menu);
                else openMenu(menu, trigger);
            });
        });

        document.addEventListener('click', function () {
            menus.forEach(function (m) {
                if (m.classList.contains('open')) closeMenu(m);
            });
        });

        document.querySelectorAll('.congress-menu-dropdown').forEach(function (dd) {
            dd.addEventListener('click', function (e) { e.stopPropagation(); });
        });
    })();
</script>
@endpush
