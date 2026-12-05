<?php

namespace App\Filament\Pages;

use App\Models\ImapAccount;
use App\Services\ImapInboxService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class NamecheapInbox extends Page
{
    protected static ?string $slug = 'namecheap-inbox';

    protected static ?string $title = 'Boîte de réception IMAP';

    protected static ?string $navigationLabel = 'Réception IMAP';

    protected static string|\UnitEnum|null $navigationGroup = 'Emails';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.namecheap-inbox';

    public ?int $accountId = null;

    public array $messages = [];

    public ?array $selectedMessage = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function getAccountsProperty(): Collection
    {
        return ImapAccount::query()->orderBy('name')->get(['id', 'name', 'email']);
    }

    public function updatedAccountId(): void
    {
        $this->messages = [];
        $this->selectedMessage = null;
    }

    public function loadMessages(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $account = ImapAccount::query()->findOrFail($this->accountId);

        try {
            $this->messages = app(ImapInboxService::class)->recentMessages($account);
            $this->selectedMessage = null;
        } catch (\Exception $exception) {
            report($exception);
            $this->messages = [];

            Notification::make()
                ->title('Connexion à la boîte impossible')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openMessage(int $uid): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $account = ImapAccount::query()->findOrFail($this->accountId);

        try {
            $this->selectedMessage = app(ImapInboxService::class)->message($account, $uid);
        } catch (\Exception $exception) {
            report($exception);

            Notification::make()
                ->title('Impossible de charger ce message')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }
}
