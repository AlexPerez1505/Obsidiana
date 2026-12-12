<?php

namespace App\Notifications;

use App\Services\Agenda\Avisos;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Avisos de los espacios de Marketing: tarea nueva, entrega recibida,
 * devuelta con correcciones, aprobada y avisos del tablón. A la campana y
 * al correo (si hay salida configurada y la persona no lo apagó en Ajustes).
 */
class EspacioMarketingAviso extends Notification
{
    public function __construct(public string $titulo, public string $texto, public string $url, public string $boton = 'Abrir') {}

    public function via(object $notifiable): array
    {
        $canales = ['database'];
        if (Avisos::hayCorreo() && filled($notifiable->email) && \App\Models\MkAjuste::correoActivo((int) $notifiable->id)) {
            $canales[] = 'mail';
        }

        return $canales;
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
}
