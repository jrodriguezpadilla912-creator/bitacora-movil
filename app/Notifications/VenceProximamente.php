<?php

namespace App\Notifications;

use App\Models\Suscripcion;
use Illuminate\Notifications\Messages\MailMessage;

class VenceProximamente extends CorreoNegocio
{
    public function __construct(public Suscripcion $suscripcion, public int $dias) {}

    public function toMail(object $notifiable): MailMessage
    {
        $cuando = $this->dias === 1 ? 'mañana' : "en {$this->dias} días";

        return $this->mensaje()
            ->subject("Tu suscripción vence {$cuando}")
            ->greeting("Tu suscripción vence {$cuando}")
            ->line("Tu plan **{$this->suscripcion->plan->nombre}** vence el **{$this->suscripcion->fecha_fin->format('d/m/Y')}** y no tiene renovación automática.")
            ->line('Renueva para que tu agenda y la app de tus clientes sigan funcionando sin interrupciones.')
            ->action('Renovar mi plan', $this->urlPlanes($notifiable));
    }
}
