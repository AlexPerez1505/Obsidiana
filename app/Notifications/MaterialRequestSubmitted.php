<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Bus\Queueable;
use App\Notifications\Concerns\AvisoPorTodosLados;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso en la campana para que los administradores revisen una solicitud. */
class MaterialRequestSubmitted extends Notification
{
    use Queueable, AvisoPorTodosLados;

    public function __construct(public MaterialRequest $solicitud) {}

    public function via(object $notifiable): array
    {
        return $this->canales($notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        $s = $this->solicitud;

        return [
            'titulo' => 'Nueva solicitud de material · '.$s->folio,
            'texto' => ($s->requester?->name ?? 'Un usuario').' solicitó '.$s->quantity.' '.$s->unit.' de '.$s->material_name.'. Revísala y atiéndela.',
            'url' => route('admin.materials.index').'#material-request-'.$s->id,
            'icono' => 'materiales',
            'material_request_id' => $s->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->correoDelAviso($notifiable);
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        $s = $this->solicitud;

        return AvisoInterno::mensaje($notifiable, 'material_solicitado', [AvisoInterno::persona($s->requester?->name, 'Un usuario'), $s->folio, 1],
            route('admin.materials.index').'#material-request-'.$s->id, 'material:'.$s->id);
    }
}
