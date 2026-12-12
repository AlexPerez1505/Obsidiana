<?php

namespace App\Notifications;

use App\Models\OrdenServicio;
use App\Models\User;
use App\Notifications\Canales\WhatsAppCanal;
use App\Services\Agenda\Avisos;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Te asignaron ST-2026-0041": a la campana con acceso directo a la orden,
 * al correo si hay salida configurada, y por WhatsApp cuando la plantilla
 * esté aprobada (config servicio_tecnico.whatsapp.asignada).
 */
class OrdenServicioAsignada extends Notification
{
    public function __construct(public OrdenServicio $orden, public User $asignadaPor, public ?string $nota = null) {}

    public function via(object $notifiable): array
    {
        $canales = ['database'];
        if (config('servicio_tecnico.whatsapp.asignada')) {
            $canales[] = WhatsAppCanal::class;
        }
        if (Avisos::hayCorreo() && filled($notifiable->email ?? null)) {
            $canales[] = 'mail';
        }

        return $canales;
    }

    public function toDatabase(object $notifiable): array
    {
        $o = $this->orden;

        return [
            'titulo' => 'Te asignaron '.$o->folio,
            'texto' => $this->asignadaPor->name.' te asignó '.$o->equipoTexto().' de '.$o->clienteTexto().'. Falla reportada: '
                .\Illuminate\Support\Str::limit($o->falla_reportada, 120).($this->nota ? ' Nota: '.$this->nota : ''),
            'url' => $this->url(),
            'icono' => 'servicios',
            'orden_servicio_id' => $o->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->orden;

        return (new MailMessage)
            ->subject('Te asignaron '.$o->folio.' · '.$o->equipoTexto())
            ->greeting('Hola '.($notifiable->name ?? ''))
            ->line($this->asignadaPor->name.' te asignó el diagnóstico de '.$o->equipoTexto().' ('.$o->clienteTexto().').')
            ->line('Falla reportada: '.$o->falla_reportada)
            ->action('Abrir la orden', $this->url());
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        return AvisoInterno::mensaje($notifiable, (string) config('servicio_tecnico.whatsapp.asignada'),
            [AvisoInterno::persona($this->asignadaPor->name), $this->orden->folio.' · '.$this->orden->equipoTexto()],
            $this->url(), 'st-asignada:'.$this->orden->id.':'.$notifiable->id);
    }

    private function url(): string
    {
        return route('st.show', $this->orden);
    }
}
