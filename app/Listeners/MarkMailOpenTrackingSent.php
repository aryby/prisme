<?php

namespace App\Listeners;

use App\Models\MailOpenTracking;
use Illuminate\Mail\Events\MessageSent;

class MarkMailOpenTrackingSent
{
    public function handle(MessageSent $event): void
    {
        $token = $event->message->getHeaders()->get('X-Prisme-Open-Tracking')?->getBodyAsString();

        if (blank($token)) {
            return;
        }

        MailOpenTracking::query()
            ->where('token', $token)
            ->whereNull('sent_at')
            ->update(['sent_at' => now()]);
    }
}
