{{-- Comentarios del espacio en una publicación ($p). --}}
<div class="es-coms">
    @foreach ($p->comentarios as $c)
        <div class="es-com">
            @include('structure.gestion_marketing.espacios._avatar', ['u' => $c->autor])
            <div><b>{{ $c->autor?->name ?? 'Alguien' }}</b><small>{{ $c->created_at->translatedFormat('j M, H:i') }}</small><p>{{ $c->texto }}</p></div>
        </div>
    @endforeach
    <form method="POST" action="{{ route('marketing.espacios.comentar', [$p->espacio_id, $p]) }}" class="es-com-form" data-live="off">
        @csrf
        @include('structure.gestion_marketing.espacios._avatar', ['u' => auth()->user()])
        <input type="text" name="texto" placeholder="Agrega un comentario para el espacio…" maxlength="5000" required>
        <button class="btn btn--ghost">Enviar</button>
    </form>
</div>
