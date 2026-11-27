<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class Bienvenida extends CorreoNegocio
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->mensaje()
            ->subject('Bienvenido a '.config('app.name'))
            ->greeting("¡Hola, {$notifiable->name}!")
            ->line("Tu refaccionaria **{$notifiable->negocio->nombre_negocio}** ya está registrada en la plataforma.")
            ->line('El siguiente paso es elegir tu plan. En cuanto se confirme el pago podrás configurar tu taller, tus servicios y tu app para clientes.')
            ->action('Elegir mi plan', $this->urlPlanes($notifiable));
    }
}
