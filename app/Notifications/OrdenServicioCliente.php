<?php

namespace App\Notifications;

use App\Models\OrdenServicio;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo al cliente con la liga de seguimiento de su equipo. */
class OrdenServicioCliente extends Notification
{
    public function __construct(public OrdenServicio $orden, public string $tipo) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->orden;
        $empresa = config('medibuy.empresa.nombre');
        $saludo = 'Hola'.($o->contacto?->nombre ? ' '.$o->contacto->nombre : '');

        $m = (new MailMessage)->greeting($saludo);

        if (in_array($this->tipo, ['presupuesto', 'ampliacion'], true)) {
            $p = $o->presupuestoPorResponder();
            $adicional = $this->tipo === 'ampliacion';

            return $m->subject(($adicional ? 'Trabajo adicional por autorizar · ' : 'Presupuesto por decidir · ').$o->folio.' · '.$o->equipoTexto())
                ->line($adicional
                    ? 'Al reparar tu '.$o->equipoTexto().' encontramos algo más. Antes de hacerlo necesitamos tu autorización.'
                    : 'Ya está el presupuesto para reparar tu '.$o->equipoTexto().'.')
                ->line('Total: $'.number_format((float) ($p?->total ?? 0), 2).($p?->vigencia_hasta ? ' · Vigente hasta el '.$p->vigencia_hasta->format('d/m/Y') : ''))
                ->line('Desde la liga puedes revisarlo, descargarlo y aprobarlo o rechazarlo desde tu celular.')
                ->action('Revisar y decidir', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        if ($this->tipo === 'plazo') {
            return $m->subject('Actualización de tu equipo · '.$o->folio)
                ->line($o->siguientePasoCliente())
                ->action('Ver el seguimiento', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        if ($this->tipo === 'enviado') {
            return $m->subject('Tu equipo va en camino · '.$o->folio)
                ->line('Enviamos tu '.$o->equipoTexto().' por '.$o->paqueteria_salida.' con la guía '.$o->guia_salida.'.')
                ->action('Ver el seguimiento', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        if ($this->tipo === 'entregado') {
            return $m->subject('Entregamos tu equipo · '.$o->folio)
                ->line('Entregamos tu '.$o->equipoTexto().($o->recibe_nombre ? ' a '.$o->recibe_nombre : '').'. Gracias por tu confianza.')
                ->action('Ver documentos del servicio', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        if ($this->tipo === 'lista') {
            return $m->subject(($o->sin_reparar ? 'Devolución de tu equipo · ' : 'Tu equipo está listo · ').$o->folio.' · '.$o->equipoTexto())
                ->line($o->sin_reparar
                    ? (filled($o->motivo_cancelacion) ? 'Se canceló la orden de servicio' : 'Registramos que no se aprobó la reparación').' de tu '.$o->equipoTexto().'. Te lo devolveremos sin reparar.'
                    : 'Tu '.$o->equipoTexto().' pasó las pruebas finales y está listo para entregarse.')
                ->line('Nos pondremos en contacto para coordinar la entrega.')
                ->action('Ver el seguimiento', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        if ($this->tipo === 'diagnostico') {
            return $m->subject('Diagnóstico listo · '.$o->folio.' · '.$o->equipoTexto())
                ->line('Ya revisamos tu '.$o->equipoTexto().'. Esto encontramos:')
                ->line($o->diagnostico_cliente)
                ->line('Lo que proponemos: '.$o->trabajo_sugerido)
                ->line('En breve te enviaremos el presupuesto para que decidas.')
                ->action('Ver el seguimiento', $o->urlCliente())
                ->salutation('Saludos, '.$empresa);
        }

        return $m->subject('Recibimos tu equipo · '.$o->folio.' · '.$o->equipoTexto())
            ->line('Recibimos tu '.$o->equipoTexto().' con el folio de seguimiento '.$o->folio.'.')
            ->line('Desde esta liga puedes ver el avance y descargar el comprobante de recepción:')
            ->action('Ver el seguimiento', $o->urlCliente())
            ->salutation('Saludos, '.$empresa);
    }
}
