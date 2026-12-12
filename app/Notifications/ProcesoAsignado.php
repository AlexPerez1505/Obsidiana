<?php

namespace App\Notifications;

use App\Models\PiezaProceso;
use App\Models\User;
use App\Services\Agenda\Avisos;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\AvisoPorTodosLados;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Notification;

/**
 * "Te asignaron Ingeniería de la pieza MB-…": a la campana y al correo
 * (si hay salida configurada). Lo manda un administrador desde Procesos.
 */
class ProcesoAsignado extends Notification
{
    use AvisoPorTodosLados;

    public function __construct(public PiezaProceso $paso, public User $quien) {}

    public function via(object $notifiable): array
    {
        return $this->canales($notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'titulo' => 'Te toca '.$this->paso->nombre().' · '.$this->pieza(),
            'texto' => $this->quien->name.' te asignó '.$this->paso->nombre().' de '.$this->equipo().'.',
            'url' => $this->url(),
            'icono' => 'procesos',
            'pieza_proceso_id' => $this->paso->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Te toca '.$this->paso->nombre().' · '.$this->pieza())
            ->greeting('Hola '.($notifiable->name ?? ''))
            ->line($this->quien->name.' te asignó '.$this->paso->nombre().' de '.$this->equipo().' ('.$this->pieza().').')
            ->action('Abrir la pieza', $this->url());
    }

    private function pieza(): string
    {
        $p = $this->paso->pieza;

        return $p->no_serie ?: $p->codigo;
    }

    private function equipo(): string
    {
        $prod = $this->paso->pieza->producto;

        return trim(collect([$prod?->tipo_equipo, $prod?->marca, $prod?->modelo])->filter()->implode(' ')) ?: 'un equipo';
    }

    private function url(): string
    {
        return route('inventory.procesos.show', $this->paso);
    }

    public function toWhatsApp(object $notifiable): ?MensajePlantilla
    {
        return AvisoInterno::mensaje($notifiable, 'proceso_asignado',
            [AvisoInterno::persona($this->quien->name), $this->paso->nombre(), $this->equipo(), $this->pieza()], $this->url(), 'proceso:'.$this->paso->id);
    }
}
