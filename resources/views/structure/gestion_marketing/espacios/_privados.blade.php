{{-- Comentarios privados de una entrega ($t): solo la persona y los responsables. --}}
<div style="border-top:1px solid var(--border); margin-top:14px; padding-top:10px">
    <h4 style="font-size:13px; margin:0 0 8px">Comentarios privados</h4>
    @foreach ($t->comentariosPrivados as $c)
        <div class="es-com" style="margin-bottom:8px">
            @include('structure.gestion_marketing.espacios._avatar', ['u' => $c->autor])
            <div><b>{{ $c->autor?->name ?? 'Alguien' }}</b><small>{{ $c->created_at->translatedFormat('j M, H:i') }}</small><p>{{ $c->texto }}</p></div>
        </div>
    @endforeach
    <form method="POST" action="{{ route('marketing.espacios.entregas.comentar', $t) }}" class="es-com-form" data-live="off">
        @csrf
        <input type="text" name="texto" placeholder="{{ (int) $t->user_id === (int) auth()->id() ? 'Escribe a quien revisa…' : 'Escribe a '.($t->user?->name ?? 'la persona').'…' }}" maxlength="5000" required>
        <button class="btn btn--ghost">Enviar</button>
    </form>
    <p class="es-muted" style="font-size:11.5px; margin:6px 0 0">Solo {{ (int) $t->user_id === (int) auth()->id() ? 'tú y los responsables' : ($t->user?->name ?? 'la persona').' y los responsables' }} ven estos comentarios.</p>
</div>
