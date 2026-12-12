<?php

namespace App\Notifications;

use App\Notifications\Canales\WhatsAppCanal;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use App\Models\AgendaEvent;
use Illuminate\Bus\Queueable;
use App\Notifications\Concerns\AvisoPorTodosLados;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AgendaEventAssigned extends Notification
{
    use Queueable, AvisoPorTodosLados;

    public function __construct(private AgendaEvent $event)
    {
    }

    public function via(object $notifiable): array
    {
        return $this->canales($notifiable);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'agenda_event_id' => $this->event->id,
            'title' => $this->event->title,
            'message' => 'Fuiste agregado como participante de la cita "'.$this->event->title.'".',
            'start_date' => $this->event->start_date?->toDateString(),
            'end_date' => $this->event->end_date?->toDateString(),
            'start_time' => $this->event->start_time,
            'type' => $this->event->event_type,
            'created_by' => $this->event->creator?->name,
            'url' => route('admin.agenda.index'),
        ];
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        $e = $this->event;
        $cuando = trim(($e->start_date?->format('d/m/Y') ?? '').' '.substr((string) $e->start_time, 0, 5));

        return AvisoInterno::mensaje($notifiable, 'agenda_evento_asignado', [$e->title, $cuando ?: 'sin fecha'],
            route('admin.agenda.index'), 'evento:'.$e->id);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correoDelAviso($notifiable);
    }
}
