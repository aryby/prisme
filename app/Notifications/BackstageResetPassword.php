<?php

namespace App\Notifications;

use App\Mail\BackstageMailHeaders;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class BackstageResetPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $message = parent::toMail($notifiable);
        $headers = BackstageMailHeaders::forMailer($message->mailer);

        if ($headers !== []) {
            $message->withSymfonyMessage(function ($mailMessage) use ($headers): void {
                foreach ($headers as $name => $value) {
                    $mailMessage->getHeaders()->addTextHeader($name, $value);
                }
            });
        }

        return $message;
    }
}
