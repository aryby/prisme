<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class MailOpenPixelController extends Controller
{
    public function __invoke(string $token)
    {
        $tracking = DB::table('mail_open_trackings')
            ->join('users', 'users.id', '=', 'mail_open_trackings.user_id')
            ->where('mail_open_trackings.token', $token)
            ->whereNotNull('mail_open_trackings.sent_at')
            ->where('users.email_open_tracking', true)
            ->select('mail_open_trackings.id')
            ->first();

        if ($tracking) {
            $table = DB::table('mail_open_trackings')->where('id', $tracking->id);

            $table->whereNull('first_opened_at')
                ->update(['first_opened_at' => now()]);

            DB::table('mail_open_trackings')
                ->where('id', $tracking->id)
                ->increment('opens', 1, [
                    'last_opened_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return Response::make(
            base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true),
            200,
            [
                'Content-Type' => 'image/gif',
                'Cache-Control' => 'no-store, private, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
