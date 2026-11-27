<?php

namespace App\Notifications;

use App\Models\Negocio;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base de los correos al dueño de la refaccionaria: todos van por mail
 * y llevan botones a su panel.
 */
abstract class CorreoNegocio extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    abstract public function toMail(object $notifiable): MailMessage;

    protected function mensaje(): MailMessage
    {
        return (new MailMessage)->salutation('Saludos, el equipo de '.config('app.name'));
    }

    protected function negocioDe(object $notifiable): ?Negocio
    {
        return match (true) {
            $notifiable instanceof Negocio => $notifiable,
            $notifiable instanceof User => $notifiable->negocio,
            default => null,
        };
    }

    /** Página de inicio del panel del negocio (/negocio/{slug}). */
    protected function urlPanel(object $notifiable): string
    {
        $negocio = $this->negocioDe($notifiable);

        return $negocio ? url("/negocio/{$negocio->slug}") : url('/negocio/login');
    }

    protected function urlPlanes(object $notifiable): string
    {
        $negocio = $this->negocioDe($notifiable);

        return $negocio ? url("/negocio/{$negocio->slug}/planes") : url('/negocio/login');
    }
}
