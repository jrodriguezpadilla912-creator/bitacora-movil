<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notificar;
use Throwable;

#[Signature('correo:prueba {email : Correo que recibirá la prueba}')]
#[Description('Envía un correo de prueba para verificar la configuración de envío')]
class CorreoPrueba extends Command
{
    public function handle(): int
    {
        $mailer = config('mail.default');
        $this->line("Servicio de correo: {$mailer}");
        $this->line('Remitente: '.config('mail.from.address'));

        if ($mailer === 'resend' && blank(config('services.resend.key'))) {
            $this->error('Falta RESEND_API_KEY en el archivo .env');

            return self::FAILURE;
        }

        try {
            Notificar::route('mail', $this->argument('email'))->notify(new class extends Notification
            {
                public function via(object $notifiable): array
                {
                    return ['mail'];
                }

                public function toMail(object $notifiable): MailMessage
                {
                    return (new MailMessage)
                        ->subject('Prueba de correo · '.config('app.name'))
                        ->greeting('¡El envío de correos funciona!')
                        ->line('Si estás leyendo esto, los negocios ya pueden recibir sus correos de bienvenida, suscripción y pagos.')
                        ->salutation('Saludos, el equipo de '.config('app.name'));
                }
            });
        } catch (Throwable $e) {
            $this->error('No se pudo enviar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info($mailer === 'log'
            ? 'Correo guardado en storage/logs/laravel.log (MAIL_MAILER=log, no se envió de verdad).'
            : 'Correo enviado. Revisa la bandeja de entrada (y spam).');

        return self::SUCCESS;
    }
}
