<?php

namespace App\Notifications;

use App\Services\Agenda\Avisos;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\AvisoPorTodosLados;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Notification;

/**
 * Avisos de los espacios de Marketing: tarea nueva, entrega recibida,
 * devuelta con correcciones, aprobada y avisos del tablón. A la campana y
 * al correo (si hay salida configurada y la persona no lo apagó en Ajustes).
 */
class EspacioMarketingAviso extends Notification
{
    use AvisoPorTodosLados;

    /** @param  array{0: string, 1: array}|null  $whatsapp  plantilla propia y sus variables ({{2}} en adelante); sin ella sale la general */
    public function __construct(public string $titulo, public string $texto, public string $url, public string $boton = 'Abrir', public ?array $whatsapp = null) {}

    public function via(object $notifiable): array
    {
        return $this->canales($notifiable, correo: \App\Models\MkAjuste::correoActivo((int) $notifiable->id));
    }

    public function toDatabase(object $notifiable): array
    {
        return ['titulo' => $this->titulo, 'texto' => $this->texto, 'url' => $this->url, 'icono' => 'marketing'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->titulo)
            ->greeting('Hola '.($notifiable->name ?? ''))
            ->line($this->texto)
            ->action($this->boton, $this->url);
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        return $this->whatsapp
            ? AvisoInterno::mensaje($notifiable, $this->whatsapp[0], $this->whatsapp[1], $this->url)
            : $this->whatsAppGeneral($notifiable);
    }
}
