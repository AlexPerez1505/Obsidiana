{{-- Lista de personas con casillas y buscador. $nombre, $marcados, $usuarios. --}}
<div data-es-pick>
    <input type="search" class="es-pick-buscar" placeholder="Buscar persona…" data-es-pick-q autocomplete="off">
    <div class="es-pick">
        @foreach ($usuarios as $usr)
            <label data-q="{{ mb_strtolower($usr->name.' '.$usr->email) }}">
                <input type="checkbox" name="{{ $nombre }}[]" value="{{ $usr->id }}" @checked(in_array($usr->id, $marcados))>
                @include('structure.gestion_marketing.espacios._avatar', ['u' => $usr])
                <span>{{ $usr->name }}</span>
            </label>
        @endforeach
    </div>
</div>
@once
@push('scripts')
<script>
document.addEventListener('input', function (e) {
    if (!e.target.matches('[data-es-pick-q]')) return;
    var q = e.target.value.trim().toLowerCase();
    e.target.closest('[data-es-pick]').querySelectorAll('label[data-q]').forEach(function (l) { l.hidden = q && !l.dataset.q.includes(q); });
});
</script>
@endpush
@endonce
