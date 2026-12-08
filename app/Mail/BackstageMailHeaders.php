<?php

namespace App\Mail;

use Backstage\Mails\Laravel\Actions\AttachUuid;
use Illuminate\Support\Str;

class BackstageMailHeaders
{
    public static function forMailer(?string $mailer = null, ?string $uuid = null): array
    {
        $mailer ??= config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport") ?? $mailer;

        if ((new AttachUuid)->shouldTrackMails($transport)) {
            return [];
        }

        return [
            config('mails.headers.uuid', 'X-Mails-UUID') => $uuid ?? (string) Str::uuid(),
        ];
    }
}
