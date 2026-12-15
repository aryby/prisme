<?php

namespace App\Providers\Filament;

use App\Filament\Pages\EditProfile;
use App\Filament\Widgets\AdminOverviewWidget;
use App\Filament\Widgets\RecentPapersWidget;
use App\Filament\Widgets\RecentUsersWidget;
use App\Filament\Widgets\SubmissionSettingsWidget;
use Backstage\Mails\MailsPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->plugin(
                MailsPlugin::make()
                    ->canManageMails(fn (): bool => auth()->user()?->isAdmin() ?? false),
            )
            ->profile(EditProfile::class)
            ->brandName('Siprisme Admin')
            ->homeUrl('/')
            ->colors([
                'primary' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup('System Management')
                    ->navigationLabel('Manage Roles'),
            )
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Symposium Management'),
                NavigationGroup::make('Emails'),
                NavigationGroup::make('Website Content'),
                NavigationGroup::make('Overview'),
                NavigationGroup::make('System Management'),
                NavigationGroup::make('User Management'),
            ])
            ->widgets([
                // AccountWidget::class,
                SubmissionSettingsWidget::class,
                AdminOverviewWidget::class,
                RecentPapersWidget::class,
                RecentUsersWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
