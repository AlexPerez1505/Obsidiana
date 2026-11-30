{{-- Galería de evidencia. $lista: evidencias; $editable: puede cambiar visibilidad/quitar. --}}
@if ($lista->isEmpty())
    <p class="st-sub" style="margin:0;">Sin archivos.</p>
@else
    <div class="st-fotos">
        @foreach ($lista as $e)
            <div class="st-foto">
                <a href="{{ route('st.evidencias.show', $e) }}" target="_blank" rel="noopener" title="{{ $e->nombre }}">
                    @if ($e->esImagen())
                        <img src="{{ route('st.evidencias.show', $e) }}" alt="{{ $e->nombre }}" loading="lazy">
                    @else
                        <div class="st-foto-doc">{{ $e->nombre ?: 'Archivo' }}</div>
                    @endif
                </a>
                <div class="st-foto-pie">
                    <span title="{{ $e->publica ? 'El cliente lo ve' : 'Solo uso interno' }}">{{ $e->publica ? 'Cliente' : 'Interno' }}</span>
                    @if ($editable)
                        <span style="display:flex; gap:2px;">
                            <form method="POST" action="{{ route('st.evidencias.visibilidad', $e) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="publica" value="{{ $e->publica ? 0 : 1 }}">
                                <button type="submit" title="{{ $e->publica ? 'Ocultar al cliente' : 'Compartir con el cliente' }}">{{ $e->publica ? 'Ocultar' : 'Compartir' }}</button>
                            </form>
                            <form method="POST" action="{{ route('st.evidencias.destroy', $e) }}" data-confirm="Se quita este archivo de la orden." data-confirm-title="Quitar archivo" data-confirm-ok="Quitar" data-confirm-danger>
                                @csrf @method('DELETE')
                                <button type="submit" title="Quitar">×</button>
                            </form>
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
