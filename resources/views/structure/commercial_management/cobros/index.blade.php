@extends('structure.commercial_management.erp')

@section('title', 'Cobranza ' . $venta->folio)

@section('erp_content')
    <x-ui.page-header :title="'Cobranza · ' . $venta->folio"
                      :subtitle="trim(($venta->customer->nombre ?? '') . ' ' . ($venta->customer->apellido ?? ''))"
                      :back="route('commercial.ventas.show', $venta)">
        <a href="{{ route('commercial.ventas.pdf', $venta) }}" target="_blank" class="erp-btn ghost sm">PDF de la venta</a>
        @if ($venta->orden_servicio_id && $venta->ordenServicio)
            @can('st.ver')<a href="{{ route('st.show', $venta->ordenServicio) }}" class="erp-btn ghost sm">Orden {{ $venta->ordenServicio->folio }}</a>@endcan
        @endif
    </x-ui.page-header>

    @if ($errors->any())
        <div class="erp-card pad" style="margin-bottom:18px; border-color:var(--danger); background:var(--danger-soft);">
            <ul style="margin:0; padding-left:18px; color:var(--danger); font-size:13px;">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($venta->cancelada())
        <div class="erp-card pad" style="margin-bottom:18px; border-color:var(--danger); background:var(--danger-soft);">
            <b style="color:var(--danger);">Venta cancelada.</b>
            <span style="font-size:13px;">Los cobros de abajo se conservan como historial y ya no se pueden registrar más.
            @if ($venta->totalCobrado() > 0.009) Queda pendiente devolver ${{ number_format($venta->totalCobrado(), 2) }} al cliente. @endif</span>
        </div>
    @endif

    {{-- ===================== Resumen ===================== --}}
    <div class="cb-stats">
        <div class="cb-stat">
            <span class="k">Total de la venta</span>
            <b>${{ number_format($venta->montoExigible(), 2) }}</b>
        </div>
        <div class="cb-stat">
            <span class="k">Cobrado</span>
            <b class="ok">${{ number_format($venta->totalCobrado(), 2) }}</b>
        </div>
        <div class="cb-stat">
            <span class="k">Saldo</span>
            <b class="{{ $venta->saldo() > 0 ? 'pend' : 'ok' }}">${{ number_format($venta->saldo(), 2) }}</b>
        </div>
        <div class="cb-stat">
            <span class="k">Estado</span>
            <b>{{ $venta->estadoPagoLabel() }}</b>
            <div class="barra"><span style="width:{{ $venta->avance() }}%"></span></div>
        </div>
    </div>

    {{-- Pagos que subieron los vendedores y esperan a alguien con NIP. --}}
    @include('structure.commercial_management.cobros._comprobantes', ['venta' => $venta, 'enCobranza' => true])

    <div class="cb-grid">
        {{-- ===================== Calendario ===================== --}}
        <div>
            <div class="erp-card pad">
                <div class="cb-head">
                    <h3>Calendario de pagos</h3>
                    <div class="cb-head-acc">
                        <button type="button" class="erp-btn ghost sm" data-abrir="modalRecorrer">Recorrer fechas</button>
                        <button type="button" class="erp-btn ghost sm" data-abrir="modalParcialidad">Agregar</button>
                        {{-- Venta que salió sin IVA: agregarlo a lo que falta de las mensualidades. --}}
                        @can('cobranza.ajustar')
                            @if ($ivaCandidatas->isNotEmpty())
                                <button type="button" class="erp-btn ghost sm" data-abrir="modalIva">Agregar IVA</button>
                            @endif
                        @endcan
                    </div>
                </div>

                @php $ivaPorPago = $ivaCandidatas->mapWithKeys(fn ($c) => [$c['pago']->id => $c['iva']]); @endphp
                @forelse ($venta->pagos as $p)
                    <div class="cb-fila">
                        <div class="cb-fila-txt">
                            <div class="t">
                                {{ $p->nombre }}
                                @if ((float) $p->iva_monto > 0)
                                    <span class="cb-iva" title="IVA agregado a esta mensualidad">+IVA ${{ number_format((float) $p->iva_monto, 2) }}</span>
                                @endif
                            </div>
                            <div class="s">
                                {{ optional($p->fecha)->format('d/m/Y') ?: 'Sin fecha' }}
                                @if ($p->cobrado() > 0)
                                    · cobrado ${{ number_format($p->cobrado(), 2) }} de ${{ number_format((float) $p->monto, 2) }}
                                @endif
                            </div>
                        </div>

                        <div class="cb-fila-monto">
                            ${{ number_format($p->saldo(), 2) }}
                            @if ($p->cobrado() > 0)
                                <div class="s" style="font-weight:400;">de ${{ number_format((float) $p->monto, 2) }}</div>
                            @endif
                        </div>

                        <span class="cb-chip es-{{ $p->estado() }}">{{ $p->estadoLabel() }}</span>

                        <div class="cb-fila-acc">
                            {{-- IVA solo a esta mensualidad: las demás no cambian. --}}
                            @can('cobranza.ajustar')
                                @if ($ivaPorPago->has($p->id))
                                    @php $ivaFila = (float) $ivaPorPago[$p->id]; @endphp
                                    <form method="POST" action="{{ route('commercial.ventas.cobros.iva.agregar', $venta) }}" style="display:inline;"
                                          data-confirmar="¿Agregar IVA solo a «{{ $p->nombre }}»? Sube ${{ number_format($ivaFila, 2) }} y queda en ${{ number_format($p->saldo() + $ivaFila, 2) }}. Las demás mensualidades no cambian.">
                                        @csrf
                                        <input type="hidden" name="pagos[]" value="{{ $p->id }}">
                                        <button type="submit" class="cb-iva-btn" title="Agregar IVA solo a esta mensualidad">+IVA</button>
                                    </form>
                                @elseif ((float) $p->iva_monto > 0 && $p->saldo() + 0.009 >= (float) $p->iva_monto)
                                    <form method="POST" action="{{ route('commercial.ventas.cobros.iva.quitar', $venta) }}" style="display:inline;"
                                          data-confirmar="¿Quitar el IVA de «{{ $p->nombre }}»? Baja ${{ number_format((float) $p->iva_monto, 2) }}. Las demás mensualidades no cambian.">
                                        @csrf
                                        <input type="hidden" name="pagos[]" value="{{ $p->id }}">
                                        <button type="submit" class="cb-iva-btn quitar" title="Quitar el IVA de esta mensualidad">−IVA</button>
                                    </form>
                                @endif
                            @endcan

                            <button type="button" class="cb-mini" title="Editar"
                                    data-editar-parcialidad
                                    data-url="{{ route('commercial.ventas.cobros.parcialidad.actualizar', [$venta, $p]) }}"
                                    data-nombre="{{ $p->nombre }}"
                                    data-fecha="{{ optional($p->fecha)->format('Y-m-d') }}"
                                    data-monto="{{ $p->monto }}"
                                    data-cobrado="{{ $p->cobrado() }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </button>

                            @if ($p->saldo() > 0 && ! $venta->cancelada() && \App\Services\Ventas\ComprobantesDePago::puedeAprobar(auth()->user(), $venta))
                                <button type="button" class="cb-mini cb-mini--ok" title="Registrar pago"
                                        data-cobrar
                                        data-parcialidad="{{ $p->id }}"
                                        data-monto="{{ $p->saldo() }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 5v14M5 12h14"/></svg>
                                </button>
                            @endif

                            @unless ($p->tieneCobros())
                                {{-- Abre la ventana que pregunta cómo cubrir lo que deja de cobrarse. --}}
                                <button type="button" class="cb-mini cb-mini--danger" title="Eliminar" @disabled(auth()->user()->cannot('cobranza.eliminar'))
                                        data-eliminar-parcialidad
                                        data-url="{{ route('commercial.ventas.cobros.parcialidad.eliminar', [$venta, $p]) }}"
                                        data-id="{{ $p->id }}"
                                        data-nombre="{{ $p->nombre }}"
                                        data-monto="{{ number_format((float) $p->monto, 2, '.', '') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
                                </button>
                            @endunless
                        </div>
                    </div>
                @empty
                    <p class="cb-vacio">Esta venta no tiene calendario de pagos.</p>
                @endforelse

                @can('cobranza.ajustar')
                    @if ($venta->pagos->contains(fn ($p) => (float) $p->iva_monto > 0))
                        <div class="cb-nota-iva">
                            Esta venta salió sin IVA y se le agregó ${{ number_format((float) $venta->pagos->sum('iva_monto'), 2) }} de IVA en sus mensualidades.
                            <form method="POST" action="{{ route('commercial.ventas.cobros.iva.quitar', $venta) }}" style="display:inline;"
                                  data-confirmar="Se quitará el IVA agregado de las mensualidades donde todavía no se ha cobrado. ¿Continuar?">
                                @csrf
                                <button type="submit" class="cb-enlace">Quitar IVA</button>
                            </form>
                        </div>
                    @endif
                @endcan

                @php $planeado = (float) $venta->pagos->sum('monto'); @endphp
                @if ($venta->pagos->isNotEmpty() && abs($planeado - $venta->montoExigible()) > 0.01)
                    <div class="cb-alerta">
                        El plan suma ${{ number_format($planeado, 2) }} y la venta exige
                        ${{ number_format($venta->montoExigible(), 2) }}.
                        <form method="POST" action="{{ route('commercial.ventas.cobros.rebalancear', $venta) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="cb-enlace">Repartir la diferencia</button>
                        </form>
                    </div>
                @endif

                @if ($excedentePendiente > 0.01)
                    <div class="cb-alerta">
                        Hay ${{ number_format($excedentePendiente, 2) }} ya cobrados que ninguna parcialidad tiene ligados todavía
                        (un abono suelto, o uno que superó lo que le tocaba a su parcialidad).
                        <form method="POST" action="{{ route('commercial.ventas.cobros.absorber-excedente', $venta) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="cb-enlace">Aplicar a lo pendiente</button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- ===================== Cobros registrados ===================== --}}
            <div class="erp-card pad" style="margin-top:18px;">
                <div class="cb-head">
                    <h3>Pagos recibidos</h3>
                    {{-- Registrar directo es validarlo: solo quien valida esta venta (con o sin IVA). --}}
                    @if (! $venta->cancelada() && \App\Services\Ventas\ComprobantesDePago::puedeAprobar(auth()->user(), $venta))
                        <button type="button" class="erp-btn sm" data-cobrar>Registrar pago</button>
                    @endif
                </div>

                @forelse ($venta->cobros as $c)
                    <div class="cb-fila">
                        <div class="cb-fila-txt">
                            <div class="t">{{ $c->folio }} · {{ $c->metodoLabel() }}</div>
                            <div class="s">
                                {{ $c->fecha->format('d/m/Y') }}
                                @if ($c->aplicaciones->count() > 1)
                                    · aplicado a {{ $c->aplicaciones->count() }} pagos:
                                    {{ $c->aplicaciones->map(fn ($a) => ($a->pago?->nombre ?? 'Pago') . ' $' . number_format((float) $a->monto, 2))->implode(' + ') }}
                                @elseif ($c->aplicaciones->count() === 1)
                                    · {{ $c->aplicaciones->first()->pago?->nombre }}
                                @elseif ($c->parcialidad)
                                    · {{ $c->parcialidad->nombre }}
                                @endif
                                @if ($c->referencia) · ref. {{ $c->referencia }} @endif
                                @if ($c->evidencias->count()) · {{ $c->evidencias->count() }} evidencia(s) @endif
                                @if ($c->editable())
                                    · <span style="color:var(--muted);" title="Se puede editar hasta {{ $c->editableHasta()->format('d/m/Y H:i') }}">editable hasta {{ $c->editableHasta()->format('d/m H:i') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="cb-fila-monto ok">${{ number_format((float) $c->monto, 2) }}</div>

                        <div class="cb-fila-acc">
                            @foreach ($c->evidencias as $ev)
                                <a href="{{ asset('storage/' . $ev->archivo) }}" target="_blank" rel="noopener"
                                   class="cb-mini" title="{{ $ev->nombre }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                </a>
                            @endforeach

                            <a href="{{ route('commercial.ventas.cobros.recibo', [$venta, $c]) }}" target="_blank"
                               class="cb-mini" title="Recibo">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                            </a>

                            {{-- Editar: solo en las primeras 24 h y quien puede registrar pagos de esta venta. --}}
                            @if ($c->editable() && ! $venta->cancelada() && auth()->user()->can('cobranza.registrar') && \App\Services\Ventas\ComprobantesDePago::puedeAprobar(auth()->user(), $venta))
                                <button type="button" class="cb-mini" title="Editar pago (hasta {{ $c->editableHasta()->format('d/m H:i') }})"
                                        data-editar-cobro
                                        data-url="{{ route('commercial.ventas.cobros.update', [$venta, $c]) }}"
                                        data-folio="{{ $c->folio }}"
                                        data-fecha="{{ $c->fecha->format('Y-m-d') }}"
                                        data-monto="{{ number_format((float) $c->monto, 2, '.', '') }}"
                                        data-metodo="{{ $c->desglose ? 'dividido' : $c->metodo }}"
                                        data-dividido="{{ $c->desglose ? $c->metodoLabel() : '' }}"
                                        data-referencia="{{ $c->referencia }}"
                                        data-nota="{{ $c->nota }}"
                                        data-tope="{{ number_format($venta->saldo() + (float) $c->monto, 2, '.', '') }}"
                                        data-hasta="{{ $c->editableHasta()->format('d/m/Y H:i') }}"
                                        data-evidencias="{{ json_encode($c->evidencias->map(fn ($ev) => ['id' => $ev->id, 'url' => asset('storage/' . $ev->archivo), 'nombre' => $ev->nombre ?: basename($ev->archivo), 'imagen' => (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $ev->archivo)])->values()) }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </button>
                            @endif

                            <form method="POST" action="{{ route('commercial.ventas.cobros.destroy', [$venta, $c]) }}"
                                  style="display:inline;" data-confirmar="Se cancelará el cobro {{ $c->folio }} y se borrarán sus evidencias.">
                                @csrf @method('DELETE')
                                <button type="submit" class="cb-mini cb-mini--danger" title="Cancelar cobro" @disabled(auth()->user()->cannot('cobranza.eliminar'))>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="cb-vacio">Todavía no se registra ningún pago.</p>
                @endforelse
            </div>
        </div>

        {{-- ===================== Bitácora ===================== --}}
        <div>
            <div class="erp-card pad">
                <h3 style="margin:0 0 14px; font-size:15px;">Movimientos</h3>

                @forelse ($venta->bitacora->take(25) as $b)
                    <div class="cb-mov">
                        <div class="t">{{ $b->descripcion }}</div>
                        <div class="s">
                            {{ $b->created_at->format('d/m/Y H:i') }}
                            @if ($b->user) · <x-ui.usuario :u="$b->user" /> @endif
                        </div>
                    </div>
                @empty
                    <p class="cb-vacio">Sin movimientos.</p>
                @endforelse
            </div>
        </div>
    </div>

    @include('structure.commercial_management.cobros._modales', ['venta' => $venta, 'metodos' => $metodos])
    @include('structure.commercial_management.cobros._estilos')
@endsection
