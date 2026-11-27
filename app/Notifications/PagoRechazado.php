<?php

namespace App\Notifications;

use App\Models\Suscripcion;
use Illuminate\Notifications\Messages\MailMessage;

class PagoRechazado extends CorreoNegocio
{
    public function __construct(public Suscripcion $suscripcion) {}

    public function toMail(object $notifiable): MailMessage
    {
        $limite = $this->suscripcion->fechaLimite()->format('d/m/Y');
        $negocio = $this->suscripcion->negocio;

        return $this->mensaje()
            ->error()
            ->subject('No pudimos cobrar tu suscripción')
            ->greeting('Hubo un problema con tu pago')
            ->line("No pudimos cobrar la renovación de **{$negocio->nombre_negocio}**. Puede ser que la tarjeta esté vencida, sin fondos o que el banco la haya rechazado.")
            ->line("Tu panel y la app de tus clientes seguirán funcionando hasta el **{$limite}**. Intentaremos cobrar de nuevo automáticamente.")
            ->line('Para evitar que se detenga, actualiza tu método de pago:')
            ->action('Actualizar método de pago', $this->urlPanel($negocio));
    }
}
