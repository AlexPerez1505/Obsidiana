<?php

namespace App\Notifications;

use App\Models\OrdenServicio;
use App\Notifications\Concerns\AvisoPorTodosLados;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso interno sencillo (campana) con liga a la orden. */
class OrdenServicioAviso extends Notification
{
    use AvisoPorTodosLados;

    public function __construct(public OrdenServicio $orden, public string $titulo, public string $texto) {}

    public function via(object $notifiable): array
    {
        return $this->canales($notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'titulo' => $this->titulo,
            'texto' => $this->texto,
            'url' => route('st.show', $this->orden),
            'icono' => 'servicios',
            'orden_servicio_id' => $this->orden->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correoDelAviso($notifiable);
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        return $this->whatsAppGeneral($notifiable);
    }
}
