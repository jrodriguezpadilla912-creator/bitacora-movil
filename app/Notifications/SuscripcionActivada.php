<?php

namespace App\Notifications;

use App\Models\Suscripcion;
use Illuminate\Notifications\Messages\MailMessage;

class SuscripcionActivada extends CorreoNegocio
{
    public function __construct(public Suscripcion $suscripcion) {}

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->suscripcion;

        return $this->mensaje()
            ->subject('Tu plan está activo')
            ->greeting('¡Listo! Tu refaccionaria ya está en línea')
            ->line("Plan: **{$s->plan->nombre}** · {$s->periodo->nombre}")
            ->line("Vigencia: del {$s->fecha_inicio->format('d/m/Y')} al {$s->fecha_fin->format('d/m/Y')}")
            ->line("El código de tu negocio es **{$notifiable->slug}**. Compártelo con tus clientes para que entren a tu app.")
            ->line('Siguiente paso: sube tu logo, configura tus servicios de taller y da de alta a tus mecánicos.')
            ->action('Ir a mi panel', $this->urlPanel($notifiable));
    }
}
