<?php

namespace App\Notifications;

use App\Models\Suscripcion;
use Illuminate\Notifications\Messages\MailMessage;

/** Se envía cuando la suscripción vence (sin pago) o se cancela. */
class SuscripcionTerminada extends CorreoNegocio
{
    public function __construct(public Suscripcion $suscripcion, public bool $cancelada = false) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mensaje()
            ->subject($this->cancelada ? 'Tu suscripción fue cancelada' : 'Tu suscripción venció')
            ->greeting($this->cancelada ? 'Cancelamos tu suscripción' : 'Tu suscripción venció')
            ->line('Tu agenda en línea y la app de tus clientes quedaron desactivadas. Tus datos se conservan: cuando vuelvas a contratar, todo seguirá ahí.')
            ->action('Volver a contratar', $this->urlPlanes($notifiable))
            ->line('Si fue un error o tienes dudas, responde a este correo.');
    }
}
