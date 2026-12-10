<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo con el código de 6 dígitos para restablecer la contraseña
 * (plantilla emails.layout, la misma para el personal y los visitantes).
 */
class PasswordResetCodeNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->code} es tu código para restablecer la contraseña")
            ->view(
                ['html' => 'emails.password-reset-code', 'text' => 'emails.password-reset-code-text'],
                [
                    'code' => $this->code,
                    'minutes' => $this->minutes,
                    'name' => $notifiable->name,
                    'url' => route('password.reset', ['email' => $notifiable->email]),
                ],
            );
    }
}
