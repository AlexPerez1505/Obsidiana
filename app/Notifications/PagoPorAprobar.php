<?php

namespace App\Notifications;

use App\Notifications\Canales\WhatsAppCanal;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use App\Mail\PagoPorAprobarMail;
use App\Models\CobroSolicitud;
use Illuminate\Notifications\Notification;

/**
 * "Juan subió un pago de $4,000 de VEN-2026-0007: revísalo."
 * Llega a la campana, al correo y al WhatsApp de TODOS los administradores
 * (y de quien valida esa venta), con el enlace directo y cómo se aprueba.
 */
class PagoPorAprobar extends Notification
{
    public function __construct(public CobroSolicitud $solicitud) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail', WhatsAppCanal::class];
    }

    public function toDatabase(object $notifiable): array
    {
        $s = $this->solicitud;

        return [
            'titulo' => 'Pago por aprobar · '.$s->venta?->folio,
            'texto' => ($s->subidoPor?->name ?? 'Un vendedor').' subió $'.number_format((float) $s->monto, 2).' ('.$s->metodoLabel().'). Ábrelo, revisa el comprobante y toca «Aprobar» con tu NIP o contraseña.',
            'url' => route('commercial.ventas.cobros.index', $s->venta_id).'#pagos-por-aprobar',
            'icono' => 'cobranza',
            'solicitud_id' => $s->id,
        ];
    }

    public function toMail(object $notifiable): PagoPorAprobarMail
    {
        return (new PagoPorAprobarMail($this->solicitud, $notifiable->name))->to($notifiable->email);
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        $s = $this->solicitud;

        return AvisoInterno::mensaje($notifiable, 'pago_por_aprobar',
            [$s->venta?->folio ?? 'sin folio', $s->metodoLabel(), '$'.number_format((float) $s->monto, 2), $s->subidoPor?->name ?? 'un vendedor'],
            route('commercial.ventas.cobros.index', $s->venta_id).'#pagos-por-aprobar', 'cobro:'.$s->id);
    }
}
