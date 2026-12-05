<?php

namespace App\Filament\Pages;

use App\Models\ImapAccount;
use App\Services\ImapInboxService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class NamecheapInbox extends Page implements HasTable
{
    use InteractsWithTable;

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

    public function mount(): void
    {
        $accountIdQuery = request()->query('accountId');
        $messageUidQuery = request()->query('messageUid');

        if ($accountIdQuery === null && $messageUidQuery === null) {
            return;
        }

        $accountId = filter_var($accountIdQuery, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($accountId !== false, 404);

        $this->accountId = $accountId;

        if ($messageUidQuery === null) {
            return;
        }

        $messageUid = filter_var($messageUidQuery, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($messageUid !== false, 404);

        $this->openMessage($messageUid);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function getAccountsProperty(): Collection
    {
        return ImapAccount::query()->orderBy('name')->get(['id', 'name', 'email']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->messages)
            ->columns([
                IconColumn::make('seen')
                    ->label('')
                    ->icon(fn (bool $state): string => $state ? 'heroicon-o-envelope-open' : 'heroicon-s-envelope')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'primary')
                    ->tooltip(fn (bool $state): string => $state ? 'Lu' : 'Non lu'),
                TextColumn::make('from')
                    ->label('Expéditeur')
                    ->weight(fn (array $record): string => $record['seen'] ? 'normal' : 'bold'),
                TextColumn::make('subject')
                    ->label('Objet')
                    ->color('primary')
                    ->weight(fn (array $record): string => $record['seen'] ? 'normal' : 'bold'),
                TextColumn::make('date')
                    ->label('Date')
                    ->dateTime('d M Y H:i')
                    ->color('gray'),
            ])
            ->recordUrl(
                fn (array $record): string => route('filament.admin.pages.namecheap-inbox', [
                    'accountId' => $this->accountId,
                    'messageUid' => $record['uid'],
                ]),
                true,
            )
            ->paginated(false)
            ->emptyStateHeading('Aucun message');
    }

    public function updatedAccountId(): void
    {
        $this->messages = [];
        $this->selectedMessage = null;
        $this->flushCachedTableRecords();
    }

    public function loadMessages(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $account = ImapAccount::query()->findOrFail($this->accountId);

        try {
            $this->messages = app(ImapInboxService::class)->recentMessages($account);
            $this->selectedMessage = null;
            $this->flushCachedTableRecords();
        } catch (\Exception $exception) {
            report($exception);
            $this->messages = [];
            $this->flushCachedTableRecords();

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
