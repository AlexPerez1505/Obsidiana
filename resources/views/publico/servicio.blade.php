<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    {{-- Privado por enlace: que no lo indexe ningún buscador. --}}
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $o->folio }} · Seguimiento de servicio · {{ config('medibuy.empresa.nombre') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @php
        use App\Models\OrdenServicio as OS;

        // Etapas que ve el cliente (simplificadas) y en cuál va su equipo.
        $etapas = ['Recibido', 'Diagnóstico', 'Presupuesto', 'Reparación', 'Listo', 'Entregado'];
        $etapa = match ($o->estado) {
            OS::RECIBIDA, OS::ASIGNADA => 0,
            OS::EN_DIAGNOSTICO => 1,
            OS::DIAGNOSTICO_PUBLICADO, OS::ESPERANDO_DECISION => 2,
            OS::APROBADA, OS::EN_REPARACION, OS::ESPERA_REFACCION, OS::AMPLIACION_PENDIENTE, OS::EN_VALIDACION => 3,
            OS::LISTA_DEVOLUCION, OS::RECHAZADA => 4,
            OS::ENTREGADA => 5,
            default => null,
        };
        if ($o->sin_reparar) {
            $etapas = ['Recibido', 'Por devolver', 'Devuelto'];
            $etapa = $o->estado === OS::ENTREGADA ? 2 : 1;
        }
        $tono = match ($o->estadoTono()) { 'ok', 'green' => 'ok', 'warn', 'amber' => 'warn', 'danger', 'red' => 'mal', default => '' };
        $con = config('medibuy.contacto');
        $tel = preg_replace('/\D+/', '', (string) ($con['telefono'] ?? ''));
        $cliente = trim(($o->customer->nombre ?? '').' '.($o->customer->apellido ?? ''));
        $v = $o->ventaVigente();
    @endphp
    <style>
        :root {
            --bg:#f7f7f8; --surface:#fff; --text:#0f172a; --text-2:#334155; --muted:#64748b; --border:#e6e8ec; --line:#eef0f3;
            --accent:#0a66ff; --accent-soft:#eef4ff; --ok:#0f8a4b; --ok-soft:#ecf8f1; --warn:#b45309; --warn-soft:#fff6ea; --mal:#c62828; --mal-soft:#fdeeee;
            --r:16px;
        }
        * { box-sizing:border-box; }
        html { -webkit-text-size-adjust:100%; }
        body { margin:0; background:var(--bg); color:var(--text); font-family:Inter, system-ui, -apple-system, "Segoe UI", sans-serif; font-size:15px; line-height:1.55; -webkit-font-smoothing:antialiased; }
        a { color:inherit; }

        .barra { position:sticky; top:0; z-index:5; background:rgba(255,255,255,.88); backdrop-filter:saturate(1.4) blur(10px); border-bottom:1px solid var(--border); }
        .barra-in { max-width:760px; margin:0 auto; padding:14px 20px; display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .marca { font-weight:700; font-size:15px; letter-spacing:-.01em; }
        .marca small { display:block; font-weight:500; font-size:12px; color:var(--muted); letter-spacing:0; }
        .folio { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:13px; font-weight:600; color:var(--text-2); background:var(--bg); border:1px solid var(--border); border-radius:999px; padding:5px 12px; white-space:nowrap; }

        .pw { max-width:760px; margin:0 auto; padding:28px 20px 56px; }
        .eyebrow { font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; }
        h1 { font-size:clamp(24px, 6vw, 32px); line-height:1.15; letter-spacing:-.02em; margin:6px 0 6px; }
        .meta { color:var(--muted); font-size:14px; }
        .estado { display:inline-flex; align-items:center; gap:8px; margin-top:16px; padding:6px 12px 6px 10px; border-radius:999px; font-size:13.5px; font-weight:600; background:var(--accent-soft); color:var(--accent); }
        .estado::before { content:""; width:8px; height:8px; border-radius:50%; background:currentColor; }
        .estado.ok { background:var(--ok-soft); color:var(--ok); }
        .estado.warn { background:var(--warn-soft); color:var(--warn); }
        .estado.mal { background:var(--mal-soft); color:var(--mal); }
        .act { display:block; margin-top:8px; font-size:12.5px; color:var(--muted); }

        /* Avance por etapas */
        .ruta { margin:28px 0 8px; display:grid; grid-template-columns:repeat(6, 1fr); gap:6px; }
        .ruta-p { display:flex; flex-direction:column; gap:8px; min-width:0; }
        .ruta-p i { display:block; height:4px; border-radius:4px; background:var(--line); }
        .ruta-p span { font-size:12px; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ruta-p.hecho i { background:var(--text); }
        .ruta-p.actual i { background:var(--accent); }
        .ruta-p.actual span { color:var(--text); font-weight:600; }
        .ruta-p.hecho span { color:var(--text-2); }

        .sig { margin-top:20px; display:flex; gap:12px; align-items:flex-start; padding:14px 16px; border-radius:12px; background:var(--surface); border:1px solid var(--border); }
        .sig svg { flex:none; color:var(--accent); margin-top:2px; }
        .sig b { display:block; font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; margin-bottom:2px; }
        .sig.cancelada svg { color:var(--muted); }

        .sec { margin-top:28px; }
        .sec > h2 { font-size:13px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; margin:0 0 10px; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r); padding:20px; }
        .k { font-size:12.5px; color:var(--muted); font-weight:500; margin:16px 0 2px; }
        .k:first-child { margin-top:0; }
        .txt { white-space:pre-line; margin:0; color:var(--text-2); }
        .fuerte { font-weight:600; color:var(--text); }
        .datos { display:grid; grid-template-columns:1fr 1fr; gap:16px 20px; }
        .datos .k { margin:0 0 2px; }

        .aviso { border-radius:12px; padding:12px 16px; margin-bottom:16px; font-size:14px; font-weight:500; }
        .aviso.ok { background:var(--ok-soft); color:var(--ok); }
        .aviso.mal { background:var(--mal-soft); color:var(--mal); }

        /* Presupuesto por decidir */
        .pres { border:1.5px solid var(--text); }
        .pres-cab { display:flex; align-items:baseline; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
        .pres-cab h3 { margin:0; font-size:17px; letter-spacing:-.01em; }
        .pres-cab .folio { font-size:12px; }
        .conceptos { width:100%; border-collapse:collapse; font-size:14px; }
        .conceptos td { padding:11px 0; border-bottom:1px solid var(--line); vertical-align:top; color:var(--text-2); }
        .conceptos td.r { text-align:right; white-space:nowrap; padding-left:12px; color:var(--text); font-variant-numeric:tabular-nums; }
        .tot { display:flex; justify-content:space-between; padding-top:8px; color:var(--muted); font-size:14px; font-variant-numeric:tabular-nums; }
        .tot.grande { color:var(--text); font-size:22px; font-weight:700; letter-spacing:-.01em; padding-top:12px; }
        .nota { font-size:13px; color:var(--muted); margin:10px 0 0; }
        .enlace { color:var(--accent); font-weight:600; text-decoration:none; }
        .btns { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:20px; }
        .btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:50px; padding:12px 16px; border-radius:12px; border:1px solid var(--border);
               background:var(--surface); color:var(--text); font:inherit; font-weight:600; font-size:15px; cursor:pointer; text-decoration:none; transition:background .15s, border-color .15s; }
        .btn:hover { border-color:#cfd4dc; }
        .btn.si { background:var(--text); border-color:var(--text); color:#fff; }
        .btn.si:hover { background:#1e293b; }
        .btn.no { color:var(--mal); }
        .btn:disabled { opacity:.6; cursor:default; }
        .panel { margin-top:14px; display:grid; gap:10px; padding-top:14px; border-top:1px solid var(--line); }
        .panel[hidden] { display:none; }
        input[type=text], textarea { width:100%; padding:13px 14px; border:1px solid var(--border); border-radius:12px; font:inherit; font-size:16px; color:var(--text); background:#fff; }
        input[type=text]:focus, textarea:focus { outline:none; border-color:var(--text); }
        .check { display:flex; gap:10px; align-items:flex-start; font-size:14px; color:var(--text-2); }
        .check input { margin-top:3px; width:18px; height:18px; accent-color:var(--text); }

        /* Documentos */
        .docs { display:grid; gap:0; padding:4px 0; }
        .doc { display:flex; align-items:center; gap:14px; padding:14px 20px; text-decoration:none; border-top:1px solid var(--line); }
        .doc:first-child { border-top:0; }
        .doc:hover { background:#fafbfc; }
        .doc .ico { flex:none; width:36px; height:36px; border-radius:10px; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--text-2); }
        .doc .tx { flex:1; min-width:0; }
        .doc .tx b { display:block; font-weight:600; font-size:14.5px; }
        .doc .tx small { color:var(--muted); font-size:12.5px; }
        .doc .fl { color:var(--muted); flex:none; }
        .docs.card { padding:0; overflow:hidden; }

        /* Fotos y videos */
        .fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; }
        .foto { position:relative; display:block; aspect-ratio:1; border-radius:12px; overflow:hidden; background:#eceef1; border:0; padding:0; cursor:zoom-in; }
        .foto img, .foto video { width:100%; height:100%; object-fit:cover; display:block; }
        .foto .play { position:absolute; inset:auto auto 8px 8px; width:30px; height:30px; border-radius:50%; background:rgba(15,23,42,.7); color:#fff; display:flex; align-items:center; justify-content:center; }
        .foto .doc-n { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; padding:10px; font-size:12px; color:var(--muted); text-align:center; word-break:break-word; }

        .visor { position:fixed; inset:0; z-index:20; background:rgba(10,12,16,.94); display:flex; align-items:center; justify-content:center; padding:56px 12px 24px; }
        .visor[hidden] { display:none; }
        .visor img, .visor video { max-width:100%; max-height:100%; border-radius:8px; }
        .visor button { position:absolute; border:0; background:rgba(255,255,255,.12); color:#fff; width:44px; height:44px; border-radius:50%; font-size:22px; cursor:pointer; }
        .visor .cerrar { top:12px; right:12px; }
        .visor .ant { left:12px; top:50%; transform:translateY(-50%); }
        .visor .sig2 { right:12px; top:50%; transform:translateY(-50%); }
        .visor .cuenta { position:absolute; top:22px; left:0; right:0; text-align:center; color:#cbd5e1; font-size:13px; }

        /* Avance */
        .linea { list-style:none; margin:0; padding:0; }
        .linea li { position:relative; padding:0 0 18px 24px; color:var(--text-2); font-size:14.5px; }
        .linea li::before { content:""; position:absolute; left:3px; top:7px; width:9px; height:9px; border-radius:50%; background:#cbd2db; }
        .linea li:first-child::before { background:var(--accent); box-shadow:0 0 0 4px var(--accent-soft); }
        .linea li:first-child { color:var(--text); font-weight:500; }
        .linea li::after { content:""; position:absolute; left:7px; top:20px; bottom:2px; width:1px; background:var(--border); }
        .linea li:last-child { padding-bottom:0; }
        .linea li:last-child::after { display:none; }
        .linea time { display:block; color:var(--muted); font-size:12.5px; font-weight:400; }
        .mas { margin-top:12px; border:0; background:none; color:var(--accent); font:inherit; font-weight:600; cursor:pointer; padding:0; }

        .envio a { display:flex; justify-content:space-between; gap:10px; padding:12px 0; border-top:1px solid var(--line); text-decoration:none; }
        .envio a:first-child { border-top:0; padding-top:0; }
        .envio .muted { color:var(--muted); font-size:13px; }

        .contacto { margin-top:36px; display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .pie { text-align:center; color:var(--muted); font-size:12.5px; margin-top:24px; }

        @media (max-width: 560px) {
            .pw { padding:22px 16px 40px; }
            .barra-in { padding:12px 16px; }
            .card { padding:18px 16px; }
            .doc { padding:14px 16px; }
            .ruta { gap:4px; }
            .ruta-p span { font-size:0; }
            .ruta-p.actual span { font-size:12px; overflow:visible; }
            .datos { grid-template-columns:1fr; gap:12px; }
            .fotos { grid-template-columns:repeat(3, 1fr); gap:6px; }
            .contacto { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>
<header class="barra">
    <div class="barra-in">
        <div class="marca">{{ config('medibuy.empresa.nombre') }}<small>Servicio técnico</small></div>
        <span class="folio">{{ $o->folio }}</span>
    </div>
</header>

<main class="pw">
    @if (session('status'))<div class="aviso ok">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="aviso mal">{{ $errors->first() }}</div>@endif

    {{-- ===== Equipo y estado ===== --}}
    <div class="eyebrow">Tu equipo</div>
    <h1>{{ $o->equipo?->nombre() }}</h1>
    <div class="meta">{{ $o->equipo?->serie ? 'Serie '.$o->equipo->serie : 'Sin serie visible' }}@if ($cliente) · {{ $cliente }}@endif</div>

    <span class="estado {{ $tono }}">{{ $o->estadoCliente() }}</span>
    <span class="act">Actualizado el {{ ($o->actualizada_cliente_en ?? $o->updated_at)->translatedFormat('d \d\e F \a \l\a\s H:i') }}</span>

    @if ($etapa !== null)
        <div class="ruta" style="grid-template-columns:repeat({{ count($etapas) }}, 1fr);" aria-label="Avance del servicio">
            @foreach ($etapas as $i => $nombre)
                <div class="ruta-p {{ $i < $etapa ? 'hecho' : ($i === $etapa ? 'actual' : '') }}" @if ($i === $etapa) aria-current="step" @endif>
                    <i></i><span>{{ $nombre }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if ($o->cancelada())
        <div class="sig cancelada">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            <div><b>Orden cancelada</b>{{ $o->motivo_cancelacion }}</div>
        </div>
    @elseif ($o->siguientePasoCliente())
        <div class="sig">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            <div><b>Siguiente paso</b>{{ $o->siguientePasoCliente() }}</div>
        </div>
    @endif

    {{-- ===== Presupuesto por decidir (lo más importante si existe) ===== --}}
    @if ($pendiente)
        @php $pp = $pendiente; @endphp
        <section class="sec" id="presupuesto">
            <h2>{{ $pp->esAmpliacion() ? 'Trabajo adicional por autorizar' : 'Presupuesto por decidir' }}</h2>
            <div class="card pres">
                <div class="pres-cab">
                    <h3>Total ${{ number_format((float) $pp->total, 2) }}</h3>
                    <span class="folio">{{ $pp->folio }}</span>
                </div>
                @if ($pp->nota_cliente)<p class="txt" style="margin:0 0 12px;">{{ $pp->nota_cliente }}</p>@endif
                <table class="conceptos">
                    @foreach ($pp->conceptos as $c)
                        <tr><td>{{ $c->descripcion }}@if ((float) $c->cantidad != 1)<br><span style="color:var(--muted); font-size:13px;">{{ rtrim(rtrim(number_format((float) $c->cantidad, 2), '0'), '.') }} × ${{ number_format((float) $c->precio_unitario, 2) }}</span>@endif</td>
                            <td class="r">${{ number_format((float) $c->importe, 2) }}</td></tr>
                    @endforeach
                </table>
                <div class="tot"><span>Subtotal</span><span>${{ number_format((float) $pp->subtotal, 2) }}</span></div>
                @if ($pp->aplica_iva)<div class="tot"><span>IVA</span><span>${{ number_format((float) $pp->iva, 2) }}</span></div>@endif
                <div class="tot grande"><span>Total</span><span>${{ number_format((float) $pp->total, 2) }}</span></div>
                <p class="nota">Vigente hasta el {{ $pp->vigencia_hasta?->format('d/m/Y') }}@if ($pp->plazo_dias) · Tiempo estimado: {{ $pp->plazo_dias }} días de trabajo @endif</p>
                @if ($pp->condiciones)<p class="nota txt">{{ $pp->condiciones }}</p>@endif
                <p class="nota"><a class="enlace" href="{{ route('publico.servicio.presupuesto', [$o->public_token, $pp->id]) }}" target="_blank" rel="noopener">Descargar PDF</a></p>

                <div class="btns">
                    <button type="button" class="btn si" data-panel="pnAprobar">Aprobar</button>
                    <button type="button" class="btn no" data-panel="pnRechazar">Rechazar</button>
                </div>

                <form method="POST" action="{{ route('publico.servicio.decidir', [$o->public_token, $pp->id]) }}" class="panel" id="pnAprobar" hidden>
                    @csrf
                    <input type="hidden" name="decision" value="aprobado">
                    <input type="text" name="nombre" maxlength="160" required placeholder="Tu nombre" autocomplete="name" value="{{ old('nombre', $o->contacto?->nombre) }}">
                    <label class="check"><input type="checkbox" name="acepto" value="1" required> Acepto el {{ $pp->esAmpliacion() ? 'trabajo adicional' : 'presupuesto' }} por ${{ number_format((float) $pp->total, 2) }} y sus condiciones.</label>
                    <button type="submit" class="btn si">Confirmar aprobación</button>
                </form>
                <form method="POST" action="{{ route('publico.servicio.decidir', [$o->public_token, $pp->id]) }}" class="panel" id="pnRechazar" hidden>
                    @csrf
                    <input type="hidden" name="decision" value="rechazado">
                    <input type="text" name="nombre" maxlength="160" required placeholder="Tu nombre" autocomplete="name" value="{{ old('nombre', $o->contacto?->nombre) }}">
                    <textarea name="motivo" rows="3" maxlength="2000" required placeholder="¿Por qué lo rechazas? Nos ayuda a mejorar.">{{ old('motivo') }}</textarea>
                    <button type="submit" class="btn no">Confirmar rechazo</button>
                    <p class="nota" style="margin:0;">{{ $pp->esAmpliacion() ? 'Seguiremos solo con el trabajo que ya autorizaste.' : 'Te devolveremos el equipo sin reparar.' }}@if (! $pp->esAmpliacion() && $o->acepta_cargo_diagnostico) Aplica el cargo de diagnóstico acordado al recibirlo: ${{ number_format((float) $o->cargo_diagnostico, 2) }}.@endif</p>
                </form>
            </div>
        </section>
    @endif

    {{-- ===== Diagnóstico ===== --}}
    @if ($o->diagnostico_publicado_en)
        <section class="sec">
            <h2>Diagnóstico</h2>
            <div class="card">
                <div class="k">Qué encontramos</div>
                <p class="txt">{{ $o->diagnostico_cliente }}</p>
                <div class="k">Qué proponemos hacer</div>
                <p class="txt">{{ $o->trabajo_sugerido }}</p>
            </div>
        </section>
    @endif

    @if ($o->sin_reparar)
        <section class="sec">
            <h2>Devolución sin reparar</h2>
            <div class="card">
                <div class="k">{{ $o->cierreSinRepararTexto() === 'Orden cancelada' ? 'Orden cancelada · Motivo' : 'Motivo' }}</div><p class="txt">{{ $o->motivo_sin_reparar }}</p>
                @if ($o->condicion_devolucion)<div class="k">Condición en que se entrega</div><p class="txt">{{ $o->condicion_devolucion }}</p>@endif
            </div>
        </section>
    @endif

    {{-- ===== Entrega y pago ===== --}}
    @if ($o->estado_entrega !== 'pendiente')
        <section class="sec">
            <h2>Entrega</h2>
            <div class="card datos">
                @if ($o->entrega_modalidad === 'paqueteria')
                    <div><div class="k">Paquetería</div><p class="txt fuerte">{{ $o->paqueteria_salida }}</p></div>
                    <div><div class="k">Guía</div><p class="txt fuerte" style="font-family:ui-monospace, Menlo, monospace;">{{ $o->guia_salida }}</p></div>
                    <div><div class="k">Enviado</div><p class="txt">{{ $o->enviada_en?->format('d/m/Y H:i') }}</p></div>
                @endif
                @if ($o->estado_entrega === 'entregado')
                    <div><div class="k">Entregado</div><p class="txt">{{ $o->entregada_en?->format('d/m/Y H:i') }}{{ $o->recibe_nombre ? ' · Recibió '.$o->recibe_nombre : '' }}</p></div>
                @endif
                @if ($v)
                    @if ($v->saldo() > 0)
                        <div><div class="k">Saldo pendiente</div><p class="txt fuerte">${{ number_format($v->saldo(), 2) }}{{ $o->vence_cobro ? ' · vence el '.$o->vence_cobro->format('d/m/Y') : '' }}</p></div>
                    @else
                        <div><div class="k">Pago</div><p class="txt" style="color:var(--ok); font-weight:600;">Pagado. ¡Gracias!</p></div>
                    @endif
                @endif
            </div>
        </section>
    @endif

    {{-- ===== Fotos y videos ===== --}}
    @if ($fotos->isNotEmpty())
        <section class="sec">
            <h2>Fotos y videos · {{ $fotos->count() }}</h2>
            <div class="fotos" data-visor-galeria>
                @foreach ($fotos as $f)
                    @php
                        $url = route('publico.servicio.evidencia', [$o->public_token, $f->id]);
                        $esVideo = str_starts_with((string) $f->mime, 'video/');
                    @endphp
                    @if ($f->esImagen() || $esVideo)
                        <button type="button" class="foto" data-visor="{{ $url }}" data-tipo="{{ $esVideo ? 'video' : 'foto' }}" aria-label="Ver {{ $f->nombre }}">
                            @if ($esVideo)
                                <video src="{{ $url }}#t=0.1" muted playsinline preload="metadata"></video>
                                <span class="play"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg></span>
                            @else
                                <img src="{{ $url }}" alt="" loading="lazy">
                            @endif
                        </button>
                    @else
                        <a class="foto" href="{{ $url }}" target="_blank" rel="noopener"><span class="doc-n">{{ $f->nombre }}</span></a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Documentos ===== --}}
    <section class="sec">
        <h2>Documentos</h2>
        @php
            $icoDoc = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
            $icoBajar = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
        @endphp
        <div class="card docs">
            <a class="doc" href="{{ route('publico.servicio.comprobante', $o->public_token) }}" target="_blank" rel="noopener">
                <span class="ico">{!! $icoDoc !!}</span><span class="tx"><b>Comprobante de recepción</b><small>PDF</small></span><span class="fl">{!! $icoBajar !!}</span>
            </a>
            @foreach ($enviados as $pe)
                <a class="doc" href="{{ route('publico.servicio.presupuesto', [$o->public_token, $pe->id]) }}" target="_blank" rel="noopener">
                    <span class="ico">{!! $icoDoc !!}</span>
                    <span class="tx"><b>{{ $pe->esAmpliacion() ? 'Trabajo adicional' : 'Presupuesto' }} {{ $pe->folio }}</b>
                        <small>{{ ['enviado' => 'Por decidir', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', 'vencido' => 'Vencido', 'sustituido' => 'Reemplazado', 'cancelado' => 'Cancelado'][$pe->estado] ?? $pe->estado }}</small></span>
                    <span class="fl">{!! $icoBajar !!}</span>
                </a>
            @endforeach
            @if ($v)
                <a class="doc" href="{{ route('publico.venta.pdf', $v->public_token) }}" target="_blank" rel="noopener">
                    <span class="ico">{!! $icoDoc !!}</span><span class="tx"><b>Documento de venta {{ $v->folio }}</b><small>PDF</small></span><span class="fl">{!! $icoBajar !!}</span>
                </a>
            @endif
            @if (in_array($o->estado, [OS::LISTA_DEVOLUCION, OS::ENTREGADA], true) && ! $o->sin_reparar)
                <a class="doc" href="{{ route('publico.servicio.reporte', $o->public_token) }}" target="_blank" rel="noopener">
                    <span class="ico">{!! $icoDoc !!}</span><span class="tx"><b>Reporte de servicio</b><small>PDF</small></span><span class="fl">{!! $icoBajar !!}</span>
                </a>
            @endif
        </div>
    </section>

    {{-- ===== Avance ===== --}}
    @if ($eventos->isNotEmpty())
        <section class="sec">
            <h2>Historial</h2>
            <div class="card">
                <ul class="linea">
                    @foreach ($eventos as $ev)
                        <li @if ($loop->index >= 6) hidden data-extra @endif>{{ $ev->descripcion }}<time>{{ $ev->created_at?->format('d/m/Y H:i') }}</time></li>
                    @endforeach
                </ul>
                @if ($eventos->count() > 6)
                    <button type="button" class="mas" data-mas>Ver todo el historial ({{ $eventos->count() }})</button>
                @endif
            </div>
        </section>
    @endif

    @if ($mismoEnvio->isNotEmpty())
        <section class="sec">
            <h2>Llegaron en el mismo envío</h2>
            <div class="card envio">
                @foreach ($mismoEnvio as $h)
                    <a href="{{ $h->urlCliente() }}"><span><b>{{ $h->folio }}</b> · {{ $h->equipo?->nombre() }}</span><span class="muted">{{ $h->estadoCliente() }}</span></a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Contacto ===== --}}
    @if ($tel || ($con['correo'] ?? null))
        <div class="contacto">
            @if ($tel)
                <a class="btn" href="https://wa.me/{{ strlen($tel) === 10 ? '52'.$tel : $tel }}?text={{ rawurlencode('Hola, les escribo por mi orden de servicio '.$o->folio.'.') }}" target="_blank" rel="noopener">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    Escríbenos
                </a>
                <a class="btn" href="tel:{{ $tel }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    Llamar
                </a>
            @elseif ($con['correo'] ?? null)
                <a class="btn" href="mailto:{{ $con['correo'] }}?subject={{ rawurlencode('Orden '.$o->folio) }}">Escríbenos por correo</a>
            @endif
        </div>
    @endif

    <div class="pie">
        {{ config('medibuy.empresa.nombre') }}@if ($con['correo'] ?? null) · {{ $con['correo'] }}@endif
    </div>
</main>

<div class="visor" data-visor-caja hidden role="dialog" aria-modal="true" aria-label="Foto en grande">
    <span class="cuenta" data-visor-cuenta></span>
    <button type="button" class="cerrar" data-visor-cerrar aria-label="Cerrar">×</button>
    <button type="button" class="ant" data-visor-mover="-1" aria-label="Anterior">‹</button>
    <div data-visor-medio style="display:contents"></div>
    <button type="button" class="sig2" data-visor-mover="1" aria-label="Siguiente">›</button>
</div>

<script>
document.querySelectorAll('[data-panel]').forEach(function (b) {
    b.addEventListener('click', function () {
        document.querySelectorAll('.panel').forEach(function (p) { p.hidden = p.id !== b.dataset.panel; });
        var panel = document.getElementById(b.dataset.panel);
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        panel.querySelector('input[type=text]').focus({ preventScroll: true });
    });
});
document.querySelectorAll('.panel').forEach(function (f) {
    f.addEventListener('submit', function () { var b = f.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Enviando…'; });
});
@if ($errors->any() && old('decision'))
    (document.getElementById(@json(old('decision') === 'aprobado' ? 'pnAprobar' : 'pnRechazar')) || {}).hidden = false;
@endif

document.querySelector('[data-mas]')?.addEventListener('click', function (e) {
    document.querySelectorAll('[data-extra]').forEach(function (li) { li.hidden = false; });
    e.currentTarget.remove();
});

// Visor de fotos y videos: deslizar, flechas y Escape.
(function () {
    var items = Array.from(document.querySelectorAll('[data-visor]'));
    if (!items.length) return;
    var caja = document.querySelector('[data-visor-caja]');
    var medio = caja.querySelector('[data-visor-medio]');
    var cuenta = caja.querySelector('[data-visor-cuenta]');
    var i = 0, x0 = null;

    function mostrar(n) {
        i = (n + items.length) % items.length;
        var it = items[i];
        medio.innerHTML = '';
        var el = document.createElement(it.dataset.tipo === 'video' ? 'video' : 'img');
        el.src = it.dataset.visor;
        if (it.dataset.tipo === 'video') { el.controls = true; el.autoplay = true; el.playsInline = true; }
        medio.appendChild(el);
        cuenta.textContent = (i + 1) + ' de ' + items.length;
        caja.querySelectorAll('[data-visor-mover]').forEach(function (b) { b.hidden = items.length < 2; });
    }
    function abrir(n) { mostrar(n); caja.hidden = false; document.body.style.overflow = 'hidden'; }
    function cerrar() { caja.hidden = true; medio.innerHTML = ''; document.body.style.overflow = ''; }

    items.forEach(function (it, n) { it.addEventListener('click', function () { abrir(n); }); });
    caja.querySelector('[data-visor-cerrar]').addEventListener('click', cerrar);
    caja.querySelectorAll('[data-visor-mover]').forEach(function (b) {
        b.addEventListener('click', function () { mostrar(i + Number(b.dataset.visorMover)); });
    });
    caja.addEventListener('click', function (e) { if (e.target === caja) cerrar(); });
    document.addEventListener('keydown', function (e) {
        if (caja.hidden) return;
        if (e.key === 'Escape') cerrar();
        if (e.key === 'ArrowRight') mostrar(i + 1);
        if (e.key === 'ArrowLeft') mostrar(i - 1);
    });
    caja.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    caja.addEventListener('touchend', function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) > 50) mostrar(i + (dx < 0 ? 1 : -1));
    });
})();
</script>
</body>
</html>
