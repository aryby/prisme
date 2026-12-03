<?php

namespace App\Filament\Pages;

use App\Models\PageContent;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EditAdminEmailSignature extends Page
{
    protected static ?string $slug = 'admin-email-signature';

    protected static ?string $title = 'Admin Email Signature';

    protected static ?string $navigationLabel = 'Email Signature';

    protected static string|\UnitEnum|null $navigationGroup = 'Emails';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 999;

    protected string $view = 'filament.pages.edit-admin-email-signature';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'signature' => PageContent::text('emails.admin-user-message.signature'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Admin message signature')
                    ->description('This closing appears at the end of emails sent to users by an admin. Use a new line for each line of the signature.')
                    ->schema([
                        Textarea::make('signature')
                            ->label('Email signature')
                            ->rows(5)
                            ->required()
                            ->maxLength(20000)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $fields = config('page-content');

        PageContent::query()->updateOrCreate(
            ['key' => 'emails.admin-user-message.signature'],
            [
                'label' => $fields['emails.admin-user-message.signature']['label'],
                'content' => $this->form->getState()['signature'],
            ],
        );

        Notification::make()
            ->title('Email signature saved')
            ->success()
            ->send();
    }
}
