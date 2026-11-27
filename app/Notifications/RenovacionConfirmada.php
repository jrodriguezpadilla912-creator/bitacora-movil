<?php

namespace App\Notifications;

use App\Models\Pago;
use App\Models\Suscripcion;
use Illuminate\Notifications\Messages\MailMessage;

class RenovacionConfirmada extends CorreoNegocio
{
    public function __construct(public Suscripcion $suscripcion, public Pago $pago) {}

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->suscripcion;

        return $this->mensaje()
            ->subject('Recibimos tu pago')
            ->greeting('¡Gracias por tu pago!')
            ->line('Recibimos $'.number_format($this->pago->monto, 2)." {$this->pago->moneda}.")
            ->line("Tu plan **{$s->plan->nombre}** ({$s->periodo->nombre}) está vigente hasta el **{$s->fecha_fin->format('d/m/Y')}**.")
            ->action('Ir a mi panel', $this->urlPanel($notifiable));
    }
}
