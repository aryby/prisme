<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;

class AdminUserMessage extends Mailable
{
    public function __construct(
        public User $user,
        public string $messageSubject,
        public string $messageBody,
    ) {}

    public function build(): self
    {
        return $this
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->messageSubject)
            ->view('emails.admin-user-message', [
                'user' => $this->user,
                'messageBody' => $this->messageBody,
            ]);
    }

    public function headers(): Headers
    {
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport") ?? $mailer;
        $driver = 'Backstage\\Mails\\Laravel\\Drivers\\'.Str::studly($transport).'Driver';

        return new Headers(text: class_exists($driver) ? [] : [
            config('mails.headers.uuid', 'X-Mails-UUID') => (string) Str::uuid(),
        ]);
    }
}
