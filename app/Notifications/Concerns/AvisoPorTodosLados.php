<?php

namespace App\Notifications\Concerns;

use App\Notifications\Canales\WhatsAppCanal;
use App\Services\Agenda\Avisos;
use App\Support\WhatsApp\AvisoInterno;
use App\Support\WhatsApp\MensajePlantilla;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Un aviso interno sale por los tres lados: la campana del sistema, el
 * correo y WhatsApp. Lo que dice el correo y el WhatsApp se toma de lo
 * que ya dice la campana (titulo, texto, url), así no se escribe dos veces.
 *
 * Cada notificación puede cambiar su WhatsApp con una plantilla propia
 * (sobrescribiendo toWhatsApp); si no, sale con la plantilla general
 * «aviso_obsidiana»: Hola {{1}}, tienes un aviso nuevo… {{2}}: {{3}}
 */
trait AvisoPorTodosLados
{
    /** Campana siempre; correo si hay correo configurado y la persona tiene correo; WhatsApp si tiene teléfono. */
    protected function canales(object $notifiable, bool $correo = true, bool $whatsapp = true): array
    {
        $canales = ['database'];
        if ($correo && Avisos::hayCorreo() && filled($notifiable->email ?? null)) {
            $canales[] = 'mail';
        }
        if ($whatsapp) {
            $canales[] = WhatsAppCanal::class;
        }

        return $canales;
    }

    /** Lo que muestra la campana, con las llaves de siempre (titulo, texto, url). */
    protected function resumenDelAviso(object $notifiable): array
    {
        $d = method_exists($this, 'toDatabase') ? $this->toDatabase($notifiable) : $this->toArray($notifiable);

        return [
            'titulo' => (string) ($d['titulo'] ?? $d['title'] ?? 'Aviso de Obsidiana'),
            'texto' => (string) ($d['texto'] ?? $d['message'] ?? ''),
            'url' => $d['url'] ?? route('dashboard'),
            'boton' => $d['boton'] ?? 'Abrir en Obsidiana',
        ];
    }

    /** Correo sencillo con el mismo título, texto y botón que la campana. */
    public function correoDelAviso(object $notifiable): MailMessage
    {
        $d = $this->resumenDelAviso($notifiable);

        $mail = (new MailMessage)
            ->subject($d['titulo'])
            ->greeting('Hola '.($notifiable->name ?? ''));
        if ($d['texto'] !== '') {
            $mail->line($d['texto']);
        }

        return $mail->action($d['boton'], $d['url']);
    }

    /** WhatsApp con la plantilla general. */
    protected function whatsAppGeneral(object $notifiable, ?string $referencia = null): ?MensajePlantilla
    {
        $d = $this->resumenDelAviso($notifiable);
        $texto = trim($d['texto']) !== '' ? trim($d['texto']) : 'Revisa el aviso.';
        if (! preg_match('/[.!?…»)]$/u', $texto)) {
            $texto .= '.';
        }

        return AvisoInterno::mensaje($notifiable, 'aviso_obsidiana', [$d['titulo'], $texto], $d['url'], $referencia);
    }
}
