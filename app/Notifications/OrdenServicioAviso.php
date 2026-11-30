<?php

namespace App\Notifications;

use App\Models\OrdenServicio;
use Illuminate\Notifications\Notification;

/** Aviso interno sencillo (campana) con liga a la orden. */
class OrdenServicioAviso extends Notification
{
    public function __construct(public OrdenServicio $orden, public string $titulo, public string $texto) {}

    public function via(object $notifiable): array
    {
        return ['database'];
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
}
