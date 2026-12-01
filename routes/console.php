<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\MailOpenTracking;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => MailOpenTracking::query()
    ->where('created_at', '<', now()->subDays(config('mails.open_tracking.retention_days')))
    ->delete())
    ->daily();
