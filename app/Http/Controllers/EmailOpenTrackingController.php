<?php

namespace App\Http\Controllers;

use Backstage\Mails\Laravel\Enums\EventType;
use Backstage\Mails\Laravel\Models\Mail as LoggedMail;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class EmailOpenTrackingController
{
    public function __invoke(string $uuid): Response
    {
        DB::transaction(function () use ($uuid): void {
            $mail = LoggedMail::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if (! $mail) {
                return;
            }

            $openedAt = now();

            $mail->events()->create([
                'type' => EventType::OPENED,
                'occurred_at' => $openedAt,
            ]);

            $mail->increment('opens', 1, ['last_opened_at' => $openedAt]);
        });

        return response(
            base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true),
            200,
            [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Content-Type' => 'image/gif',
                'Expires' => '0',
                'Pragma' => 'no-cache',
            ],
        );
    }
}
