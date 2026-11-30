<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Aviso en la campana para que los administradores revisen una solicitud. */
class MaterialRequestSubmitted extends Notification
{
    use Queueable;

    public function __construct(public MaterialRequest $solicitud) {}

    public function via(object $notifiable): array
    {
        return ['database'];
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
}
