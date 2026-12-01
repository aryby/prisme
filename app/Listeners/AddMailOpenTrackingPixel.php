<?php

namespace App\Listeners;

use App\Models\MailOpenTracking;
use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;

class AddMailOpenTrackingPixel
{
    public function handle(MessageSending $event): void
    {
        if (
            ! config('mails.open_tracking.enabled')
            || in_array($event->data['mailer'] ?? null, ['log', 'array'], true)
            || blank($event->message->getHtmlBody())
            || $event->message->getHeaders()->has('X-Prisme-Open-Tracking')
        ) {
            return;
        }

        $recipients = collect([
            ...$event->message->getTo(),
            ...$event->message->getCc(),
            ...$event->message->getBcc(),
        ])
            ->map(fn (Address $address): string => Str::lower($address->getAddress()))
            ->unique()
            ->values();

        if ($recipients->count() !== 1) {
            return;
        }

        $user = User::query()
            ->where('email', $recipients->first())
            ->where('email_open_tracking', true)
            ->whereNotNull('email_verified_at')
            ->first();

        if (! $user) {
            return;
        }

        $token = (string) Str::uuid();
        $trackingUrl = route('mail-open.pixel', ['token' => $token]);

        if (parse_url($trackingUrl, PHP_URL_SCHEME) !== 'https') {
            return;
        }

        MailOpenTracking::query()->create([
            'token' => $token,
            'user_id' => $user->getKey(),
            'subject' => $event->message->getSubject(),
        ]);

        $event->message->getHeaders()->addTextHeader('X-Prisme-Open-Tracking', $token);
        $event->message->html(
            $event->message->getHtmlBody()
                .'<img src="'.$trackingUrl.'" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0" />',
        );
    }
}
