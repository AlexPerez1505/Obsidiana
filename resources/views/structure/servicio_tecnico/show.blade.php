@extends('layouts.dashboard')
@section('title', $o->folio.' · Servicio técnico')
@section('page-title', 'Servicio técnico')

@section('content')
    @include('structure.servicio_tecnico._estilos')
    @php
        use App\Models\OrdenServicio as OS;
        $user = auth()->user();
        $corregirDiag = $esIngeniero && $o->diagnosticoCorregible() && request('editar') === 'diagnostico';
        $editarDiag = $esIngeniero && ($o->diagnosticoEditable() || $corregirDiag);
        $pruebas = $o->pruebas->where('etapa', 'diagnostico')->values();
        $filasPruebas = old('pruebas', $pruebas->map(fn ($p) => $p->only(['prueba', 'resultado', 'observacion']))->all()) ?: [['prueba' => '', 'resultado' => 'ok', 'observacion' => '']];
        $filasRef = old('refacciones', $o->refacciones_necesarias ?? []) ?: [['nombre' => '', 'cantidad' => 1, 'refaccion_id' => null]];
        $pasos = $o->pasos();
        // Etapa ya hecha: queda plegada (se consulta con «Ver…») para que solo se vea lo que sigue.
        $diagHecho = ($o->diagnostico_publicado_en || $o->sin_reparar) && ! $editarDiag;
        $recepcionHecha = $o->diagnostico_publicado_en || $o->sin_reparar;
        $garantia = $o->equipo?->garantia;
    @endphp

    <x-ui.page-header :title="$o->folio" :back="route('st.index')" />

    <div class="st-grid">
        <div>
            {{-- Cabecera --}}
            <x-ui.card>
                <div class="st-cab">
                    <div style="min-width:0;">
                        <h2>{{ $o->equipo?->nombre() }}</h2>
                        <div class="st-sub" style="font-size:13px;">
                            {{ $o->equipo?->serie ? 'Serie '.$o->equipo->serie : 'Sin serie' }}
                            @if ($o->equipo?->inventario_cliente) · Inventario {{ $o->equipo->inventario_cliente }} @endif
                            · {{ $o->clienteTexto() }}
                        </div>
                        <div class="st-estados">
                            <span class="badge badge--{{ $o->estadoTono() }}" title="Estado técnico">{{ $o->estadoLabel() }}</span>
                            <span class="badge {{ $o->estado_entrega === 'entregado' ? 'badge--ok' : 'badge--plain' }}" title="Devolución">Devolución: {{ $o->cancelada() ? '—' : mb_strtolower($o->estadoEntregaLabel()).($o->sin_reparar ? ' (sin reparar)' : '') }}</span>
                            @if (! $o->sin_reparar && $o->totalAutorizado() > 0)
                                <span class="badge badge--ok" title="Presupuesto base + trabajos adicionales aprobados">Autorizado ${{ number_format($o->totalAutorizado(), 2) }}</span>
                            @endif
                            @php [$cobroTxtH, $cobroTonoH] = $o->estadoCobro(); @endphp
                            <span class="badge badge--{{ $cobroTonoH }}" title="Cobranza">Cobro: {{ mb_strtolower($cobroTxtH) }}{{ $o->saldo() > 0 ? ' $'.number_format($o->saldo(), 2) : '' }}</span>
                            @if ($garantia)
                                <span class="badge {{ $garantia->vence?->isFuture() ? 'badge--ok' : 'badge--plain' }}" title="Póliza {{ $garantia->folio }}">
                                    Garantía MediBuy {{ $garantia->vence?->isFuture() ? 'vigente' : 'vencida' }} · {{ $garantia->vence?->format('d/m/Y') }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap; justify-content:flex-end;">
                        <a href="{{ route('st.comprobante', $o) }}" target="_blank" rel="noopener" class="btn btn--ghost">Comprobante</a>
                        <button type="button" class="btn btn--ghost" id="stCopiarLiga" data-url="{{ $o->urlCliente() }}">Liga del cliente</button>
                        @can('st.asignar')
                            @unless ($o->cancelada() || $o->sin_reparar || $o->estado === OS::ENTREGADA)
                                <button type="button" class="btn {{ $o->ingeniero_id ? 'btn--ghost' : '' }}" data-abrir="dlgAsignar">{{ $o->ingeniero_id ? 'Reasignar' : 'Asignar ingeniero' }}</button>
                            @endunless
                        @endcan
                        @if ($esIngeniero && $o->estado === OS::ASIGNADA)
                            <form method="POST" action="{{ route('st.diagnostico.iniciar', $o) }}">@csrf<button class="btn" type="submit">Iniciar diagnóstico</button></form>
                        @endif
                        @if ($esIngeniero && $o->estado === OS::APROBADA)
                            <form method="POST" action="{{ route('st.reparacion.iniciar', $o) }}">@csrf<button class="btn" type="submit">Iniciar reparación</button></form>
                        @endif
                        @if ($o->validada_en && ! $o->sin_reparar)
                            <a href="{{ route('st.reporte', $o) }}" target="_blank" rel="noopener" class="btn">Reporte de servicio</a>
                        @endif
                    </div>
                </div>

                <div class="st-siguiente">
                    <b>Siguiente paso</b>
                    {{ $o->siguienteAccion() }}{{ $o->ingeniero ? ' · Responsable: '.$o->ingeniero->name : '' }}
                </div>

                @if ($o->cancelada())
                    <x-ui.alert type="danger" style="margin:14px 0 0;">Orden cancelada. Motivo: {{ $o->motivo_cancelacion }}</x-ui.alert>
                @endif

                @if ($o->sin_reparar)
                    <x-ui.alert type="danger" style="margin:14px 0 0;">{{ $o->cierreSinRepararTexto() }}. Motivo: {{ $o->motivo_sin_reparar }}{{ $o->estado === OS::LISTA_DEVOLUCION ? ' — El proceso terminó: solo falta devolver el equipo.' : '' }}</x-ui.alert>
                @endif

                <div class="st-pasos" aria-label="Etapas">
                    @foreach ($pasos as $nombre => $clase)
                        <div class="st-paso {{ $clase ? 'is-'.$clase : '' }}">{{ $nombre }}</div>
                    @endforeach
                </div>
            </x-ui.card>

            {{-- Recepción --}}
            <x-ui.card style="margin-top:18px;">
                <div class="st-sec-cab">
                    <h3>Recepción</h3>
                    @can('st.recibir')
                        @unless (in_array($o->estado, [OS::ENTREGADA, OS::CANCELADA], true))
                            <a href="{{ route('st.edit', $o) }}" class="btn btn--ghost" style="font-size:12.5px;">Editar orden</a>
                        @endunless
                        @if ($o->guia_entrada)
                            <a href="{{ route('st.create', ['desde' => $o->id]) }}" class="btn btn--ghost" style="font-size:12.5px;">Recibir otro equipo de este envío</a>
                        @endif
                    @endcan
                </div>
                @if ($recepcionHecha)<details class="st-plegado"><summary>Ver datos de la recepción</summary>@endif
                <div class="st-datos">
                    <div class="st-dato"><div class="k">Atendió</div><div class="v"><x-ui.usuario :u="$o->receptor" vacio="—" /></div></div>
                    <div class="st-dato"><div class="k">Fecha</div><div class="v">{{ $o->recibida_en?->format('d/m/Y H:i') }}</div></div>
                    <div class="st-dato"><div class="k">Llegó</div><div class="v">{{ $o->llegada === 'paqueteria' ? 'Por paquetería'.($o->paqueteria_entrada ? ' ('.$o->paqueteria_entrada.')' : '') : 'En persona' }}</div></div>
                    @if ($o->guia_entrada)<div class="st-dato"><div class="k">Guía de entrada</div><div class="v">{{ $o->guia_entrada }}</div></div>@endif
                    <div class="st-dato"><div class="k">Contacto autorizado</div><div class="v">{{ $o->contacto ? $o->contacto->nombre.($o->contacto->telefono ? ' · '.$o->contacto->telefono : '') : 'Sin contacto' }}</div></div>
                    <div class="st-dato"><div class="k">Cargo de diagnóstico</div><div class="v">{{ $o->acepta_cargo_diagnostico ? '$'.number_format((float) $o->cargo_diagnostico, 2).' aceptado' : 'No acordado' }}</div></div>
                </div>
                <div class="st-datos" style="margin-top:14px;">
                    <div class="st-dato"><div class="k">Falla que reporta el cliente</div><p class="st-texto">{{ $o->falla_reportada }}</p></div>
                    <div class="st-dato"><div class="k">Condición física</div><p class="st-texto">{{ $o->condicion_fisica ?: '—' }}</p></div>
                    <div class="st-dato"><div class="k">Accesorios</div><p class="st-texto">{{ implode(', ', $o->accesoriosTexto()) ?: 'Ninguno' }}</p></div>
                </div>
                @if ($mismoEnvio->isNotEmpty())
                    <div class="st-siguiente" style="border-left-color:var(--accent);">
                        <b>Llegaron en la misma guía</b>
                        @foreach ($mismoEnvio as $h)
                            <a href="{{ route('st.show', $h) }}">{{ $h->folio }}</a> ({{ $h->equipo?->nombre() }}){{ $loop->last ? '' : ' · ' }}
                        @endforeach
                    </div>
                @endif
                <div style="margin-top:14px;">
                    @include('structure.servicio_tecnico._galeria', ['lista' => $o->evidencias->where('etapa', 'recepcion'), 'editable' => $user->can('st.asignar')])
                </div>
                @if ($recepcionHecha)</details>@endif
            </x-ui.card>

            {{-- Diagnóstico --}}
            <x-ui.card style="margin-top:18px;" id="diagnostico">
                <div class="st-sec-cab">
                    <h3>Diagnóstico</h3>
                    @if ($o->diagnostico_publicado_en)
                        <span style="display:flex; gap:8px; align-items:center;">
                            <span class="badge badge--ok">Publicado {{ $o->diagnostico_publicado_en->format('d/m/Y H:i') }}</span>
                            @if ($esIngeniero && $o->diagnosticoCorregible() && ! $corregirDiag)
                                <a href="{{ route('st.show', [$o, 'editar' => 'diagnostico']) }}#diagnostico" class="btn btn--ghost" style="font-size:12.5px;">Editar diagnóstico</a>
                            @endif
                        </span>
                    @elseif ($o->diagnostico_iniciado_en)
                        <span class="badge badge--warn">En curso desde {{ $o->diagnostico_iniciado_en->format('d/m/Y H:i') }}</span>
                    @endif
                </div>

                @if ($diagHecho)<details class="st-plegado"><summary>Ver diagnóstico</summary>@endif
                @if ($editarDiag)
                    <form method="POST" action="{{ route('st.diagnostico.guardar', $o) }}" id="dgForm">
                        @csrf @method('PUT')

                        <span class="st-etq">Pruebas realizadas</span>
                        <div class="st-filas-edit" id="dgPruebas">
                            @foreach ($filasPruebas as $i => $p)
                                <div class="st-fila-edit">
                                    <input type="text" name="pruebas[{{ $i }}][prueba]" value="{{ $p['prueba'] ?? '' }}" placeholder="Ej. Salida de video" maxlength="200">
                                    <select name="pruebas[{{ $i }}][resultado]">
                                        @foreach ($resultados as $k => $t)<option value="{{ $k }}" @selected(($p['resultado'] ?? 'ok') === $k)>{{ $t }}</option>@endforeach
                                    </select>
                                    <input type="text" name="pruebas[{{ $i }}][observacion]" value="{{ $p['observacion'] ?? '' }}" placeholder="Observación" maxlength="500">
                                    <button type="button" class="st-quitar" data-quitar-fila aria-label="Quitar">×</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn--ghost" data-agregar="dgPruebas" style="margin-top:8px; font-size:12.5px;">+ Prueba</button>

                        <div class="rgrid-2" style="margin-top:16px;">
                            <div class="st-privado">
                                <span class="st-etq">Interno · Falla confirmada (técnica)</span>
                                <textarea data-no-mayus name="falla_confirmada" rows="4" maxlength="5000" style="width:100%;" placeholder="Lo que se comprobó en el banco de pruebas.">{{ old('falla_confirmada', $o->falla_confirmada) }}</textarea>
                            </div>
                            <div class="st-privado">
                                <span class="st-etq">Interno · Notas</span>
                                <textarea data-no-mayus name="notas_internas" rows="4" maxlength="5000" style="width:100%;" placeholder="Costos, proveedores, pendientes… nunca las ve el cliente.">{{ old('notas_internas', $o->notas_internas) }}</textarea>
                            </div>
                        </div>
                        <div class="rgrid-2" style="margin-top:12px;">
                            <div>
                                <span class="st-etq">Lo ve el cliente · Qué encontramos</span>
                                <textarea data-no-mayus name="diagnostico_cliente" rows="4" maxlength="5000" style="width:100%;" placeholder="En palabras sencillas: qué tiene el equipo.">{{ old('diagnostico_cliente', $o->diagnostico_cliente) }}</textarea>
                            </div>
                            <div>
                                <span class="st-etq">Lo ve el cliente · Qué proponemos hacer</span>
                                <textarea data-no-mayus name="trabajo_sugerido" rows="4" maxlength="5000" style="width:100%;" placeholder="Ej. Cambiar la tarjeta de video y calibrar.">{{ old('trabajo_sugerido', $o->trabajo_sugerido) }}</textarea>
                            </div>
                        </div>

                        <span class="st-etq" style="margin-top:16px; display:block;">Refacciones necesarias (pasan al presupuesto)</span>
                        <datalist id="dgCatalogo">
                            @foreach ($refacciones as $r)<option value="{{ $r->name }}" data-id="{{ $r->id }}">Existencia: {{ $r->stock }}</option>@endforeach
                        </datalist>
                        <div class="st-filas-edit" id="dgRef">
                            @foreach ($filasRef as $i => $r)
                                <div class="st-fila-edit ref">
                                    <input type="text" name="refacciones[{{ $i }}][nombre]" value="{{ $r['nombre'] ?? '' }}" list="dgCatalogo" placeholder="Del catálogo o escrita" maxlength="255" data-ref-nombre>
                                    <input name="refacciones[{{ $i }}][cantidad]" type="number" min="1" max="999" value="{{ $r['cantidad'] ?? 1 }}">
                                    <input type="hidden" name="refacciones[{{ $i }}][refaccion_id]" value="{{ $r['refaccion_id'] ?? '' }}" data-ref-id>
                                    <button type="button" class="st-quitar" data-quitar-fila aria-label="Quitar">×</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn--ghost" data-agregar="dgRef" style="margin-top:8px; font-size:12.5px;">+ Refacción</button>

                        <div class="st-acciones" style="margin:18px 0 0;">
                            @if ($corregirDiag)
                                <a href="{{ route('st.show', $o) }}#diagnostico" class="btn btn--ghost">Cancelar</a>
                                <button type="submit" class="btn">Guardar cambios</button>
                            @else
                                <button type="submit" class="btn btn--ghost">Guardar avance</button>
                                <button type="submit" class="btn" name="publicar" value="1" id="dgPublicar">Guardar y publicar al cliente</button>
                            @endif
                        </div>
                        @if ($corregirDiag)
                            <p class="st-sub" style="text-align:right; margin:6px 0 0;">Ya está publicado: al guardar, el cliente verá la versión corregida en su seguimiento. Si cambian las refacciones, ajusta también el presupuesto.</p>
                        @elseif ($falta)
                            <p class="st-sub" style="text-align:right; margin:6px 0 0;">Para publicar falta: {{ implode(', ', $falta) }}.</p>
                        @endif
                    </form>
                @elseif ($o->falla_confirmada || $o->diagnostico_cliente)
                    @if ($pruebas->isNotEmpty())
                        <table class="st-tabla" style="margin-bottom:14px;">
                            <thead><tr><th>Prueba</th><th>Resultado</th><th>Observación</th></tr></thead>
                            <tbody>
                                @foreach ($pruebas as $p)
                                    <tr><td>{{ $p->prueba }}</td>
                                        <td><span class="badge {{ $p->resultado === 'ok' ? 'badge--ok' : ($p->resultado === 'falla' ? 'badge--danger' : 'badge--plain') }}">{{ $resultados[$p->resultado] ?? $p->resultado }}</span></td>
                                        <td>{{ $p->observacion ?: '—' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <div class="rgrid-2">
                        <div class="st-privado"><span class="st-etq">Interno · Falla confirmada</span><p class="st-texto">{{ $o->falla_confirmada ?: '—' }}</p></div>
                        <div class="st-privado"><span class="st-etq">Interno · Notas internas</span><p class="st-texto">{{ $o->notas_internas ?: '—' }}</p></div>
                        <div><span class="st-etq">Lo ve el cliente · Qué encontramos</span><p class="st-texto">{{ $o->diagnostico_cliente ?: '—' }}</p></div>
                        <div><span class="st-etq">Lo ve el cliente · Qué proponemos</span><p class="st-texto">{{ $o->trabajo_sugerido ?: '—' }}</p></div>
                    </div>
                    @if ($o->refacciones_necesarias)
                        <span class="st-etq" style="margin-top:12px; display:block;">Refacciones necesarias</span>
                        <p class="st-texto">@foreach ($o->refacciones_necesarias as $r){{ $r['cantidad'] }} × {{ $r['nombre'] }}{{ $loop->last ? '' : ' · ' }}@endforeach</p>
                    @endif
                @else
                    <p class="st-sub" style="margin:0;">
                        {{ $o->ingeniero ? 'Aún no hay diagnóstico. Lo hace '.$o->ingeniero->name.'.' : 'Primero asigna la orden a un ingeniero.' }}
                    </p>
                @endif

                {{-- Ya publicado no se pide nada más aquí: para agregar fotos está «Editar diagnóstico». --}}
                @if ($editarDiag)
                    @include('structure.servicio_tecnico._subir_evidencia', ['etapa' => 'diagnostico', 'publica' => false])
                @endif
                <div style="margin-top:14px;">
                    @include('structure.servicio_tecnico._galeria', ['lista' => $o->evidencias->where('etapa', 'diagnostico'), 'editable' => $editarDiag || $user->can('st.asignar')])
                </div>
                @if ($diagHecho)</details>@endif
            </x-ui.card>

            @include('structure.servicio_tecnico._presupuestos')
            @include('structure.servicio_tecnico._reparacion')
            @include('structure.servicio_tecnico._validacion')
            @include('structure.servicio_tecnico._devolucion')
        </div>

        {{-- Lateral --}}
        <div>
            <x-ui.card>
                <div class="st-sec-cab"><h3>Asignaciones</h3></div>
                @forelse ($o->asignaciones as $a)
                    <div style="font-size:13px; padding:6px 0; border-bottom:1px solid var(--border);">
                        <b><x-ui.usuario :u="$a->ingeniero" /></b>
                        <span class="st-sub">{{ $a->anterior ? 'Antes: '.$a->anterior->name.' · ' : '' }}por <x-ui.usuario :u="$a->asignadaPor" vacio="—" /> · {{ $a->created_at?->format('d/m/Y H:i') }}</span>
                        @if ($a->nota)<span class="st-sub">“{{ $a->nota }}”</span>@endif
                    </div>
                @empty
                    <p class="st-sub" style="margin:0;">Sin asignar todavía.</p>
                @endforelse
            </x-ui.card>

            <x-ui.card style="margin-top:18px;">
                <div class="st-sec-cab"><h3>Bitácora</h3><span class="st-sub">● lo ve el cliente</span></div>
                <ul class="st-linea">
                    @foreach ($o->eventos as $ev)
                        <li class="{{ $ev->publico ? 'is-publico' : '' }}">
                            {{ $ev->descripcion }}
                            <time>{{ $ev->created_at?->format('d/m/Y H:i') }} · <x-ui.usuario :u="$ev->usuario" vacio="Sistema" /></time>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            @can('st.cancelar')
                @if ($o->cancelable())
                    <button type="button" class="btn btn--ghost" data-abrir="dlgCancelar" style="margin-top:12px; width:100%; color:var(--danger);">Cancelar orden</button>
                @endif
            @endcan
        </div>
    </div>

    {{-- Asignar --}}
    @can('st.asignar')
        <dialog class="st-dialog" id="dlgAsignar">
            <form method="POST" action="{{ route('st.asignar', $o) }}">
                @csrf
                <h3>{{ $o->ingeniero_id ? 'Reasignar' : 'Asignar' }} {{ $o->folio }}</h3>
                <select name="ingeniero_id" required>
                    <option value="">Elige al ingeniero</option>
                    @foreach ($ingenieros as $i)
                        <option value="{{ $i->id }}" @disabled($i->id === $o->ingeniero_id)>{{ $i->name }}{{ $i->id === $o->ingeniero_id ? ' (actual)' : '' }}</option>
                    @endforeach
                </select>
                <textarea data-no-mayus name="nota" rows="2" maxlength="500" placeholder="Nota para el ingeniero (opcional)"></textarea>
                <p class="st-sub" style="margin:0;">Le llega un aviso con acceso directo a la orden.</p>
                <div class="st-dialog-acc">
                    <button type="button" class="btn btn--ghost" data-cerrar>Cancelar</button>
                    <button type="submit" class="btn">Asignar</button>
                </div>
            </form>
        </dialog>
    @endcan

    @can('st.cancelar')
        <dialog class="st-dialog" id="dlgCancelar">
            <form method="POST" action="{{ route('st.cancelar', $o) }}">
                @csrf
                <h3>Cancelar {{ $o->folio }}</h3>
                <textarea data-no-mayus name="motivo" rows="3" minlength="5" maxlength="1000" required placeholder="¿Por qué se cancela? El cliente verá este motivo."></textarea>
                @if ($o->refaccionesDeInventario()->isNotEmpty())
                    <label class="rc-check"><input type="checkbox" name="regresar_refacciones" value="1" checked> Regresar al inventario lo que se tomó: {{ $o->refaccionesDeInventario()->map(fn ($t) => (int) $t->cantidad.' × '.$t->descripcion)->implode(', ') }}. Desmárcalo si se quedó instalado.</label>
                @endif
                <p class="st-sub" style="margin:0;">El proceso termina aquí: el equipo queda solo por devolver, sin reparar. No se puede deshacer.</p>
                <div class="st-dialog-acc">
                    <button type="button" class="btn btn--ghost" data-cerrar>Volver</button>
                    <button type="submit" class="btn btn--danger">Cancelar orden</button>
                </div>
            </form>
        </dialog>
    @endcan

    @push('scripts')
    <script>
    (function () {
        document.querySelectorAll('[data-abrir]').forEach(function (b) {
            b.addEventListener('click', function () {
                var dlg = document.getElementById(b.dataset.abrir);
                // El botón ya dice qué se quiere hacer: se deja marcada esa opción.
                var op = b.dataset.accion && dlg.querySelector('[name=accion][value="' + b.dataset.accion + '"]');
                if (op) op.checked = true;
                dlg.showModal();
            });
        });
        document.querySelectorAll('dialog [data-cerrar]').forEach(function (b) {
            b.addEventListener('click', function () { b.closest('dialog').close(); });
        });

        var liga = document.getElementById('stCopiarLiga');
        liga && liga.addEventListener('click', function () {
            navigator.clipboard.writeText(liga.dataset.url).then(function () { showToast('Se copió la liga de seguimiento del cliente.'); },
                function () { showToast(liga.dataset.url); });
        });

        // Filas que se agregan y quitan (pruebas y refacciones).
        document.querySelectorAll('[data-agregar]').forEach(function (b) {
            b.addEventListener('click', function () {
                var caja = document.getElementById(b.dataset.agregar), base = caja.lastElementChild, nueva = base.cloneNode(true);
                var n = caja.children.length;
                nueva.querySelectorAll('input, select').forEach(function (el) {
                    el.name = el.name.replace(/\[\d+\]/, '[' + n + ']');
                    if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = el.type === 'number' ? 1 : '';
                });
                caja.appendChild(nueva);
                var primero = nueva.querySelector('input'); primero && primero.focus();
            });
        });
        document.addEventListener('click', function (e) {
            var q = e.target.closest('[data-quitar-fila]');
            if (!q) return;
            var fila = q.closest('.st-fila-edit'), caja = fila.parentNode;
            if (caja.children.length > 1) fila.remove();
            else fila.querySelectorAll('input').forEach(function (el) { el.value = el.type === 'number' ? 1 : ''; });
        });

        // Refacción del catálogo: se guarda su id si el nombre coincide.
        var catalogo = {};
        document.querySelectorAll('#dgCatalogo option').forEach(function (o) { catalogo[o.value] = o.dataset.id; });
        document.addEventListener('input', function (e) {
            if (!e.target.matches('[data-ref-nombre]')) return;
            e.target.closest('.st-fila-edit').querySelector('[data-ref-id]').value = catalogo[e.target.value] || '';
        });

        // Publicar pide confirmación: el cliente lo verá de inmediato.
        var pub = document.getElementById('dgPublicar');
        pub && pub.addEventListener('click', function (e) {
            if (pub.dataset.ok === '1') return;
            e.preventDefault();
            confirmModal({ title: 'Publicar diagnóstico', message: 'El cliente verá «Qué encontramos», «Qué proponemos» y la evidencia que compartiste. Las notas internas y la falla técnica no se publican.', confirmText: 'Publicar' })
                .then(function (ok) { if (ok) { pub.dataset.ok = '1'; pub.click(); } });
        });
    })();
    </script>
    @endpush
@endsection
