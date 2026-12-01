<?php

namespace App\Providers;

use App\Listeners\AddMailOpenTrackingPixel;
use App\Listeners\MarkMailOpenTrackingSent;
use App\Models\PartnerLogo;
use App\Models\Review;
use App\Observers\ReviewObserver;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:16384'],
        ]);

        Review::observe(ReviewObserver::class);

        Event::listen(MessageSending::class, AddMailOpenTrackingPixel::class);
        Event::listen(MessageSent::class, MarkMailOpenTrackingSent::class);

        View::composer('layouts.partials.header', function ($view): void {
            $view->with(
                'partnerLogos',
                PartnerLogo::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(),
            );
        });
    }
}
