<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessageResource\Pages\ListContactMessages;
use App\Models\ContactMessage;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Filament\Forms\Components\RichEditor;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Symposium Management';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::unread()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact message')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('subject')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        RichEditor::make('message')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Admin response')
                    ->schema([
                        RichEditor::make('response')
                            ->label('Response to contact')
                            ->columnSpanFull()
                            ->helperText('Saving a new or edited response sends it to the contact email.')
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('email_attachments')
                            ->label('Attachments')
                            ->multiple()
                            ->maxFiles(5)
                            ->maxSize(10240)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->storeFiles(false)
                            ->helperText('PDF, JPEG, PNG or WebP; up to 5 files, 10 MB each.')
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('responded_at')
                            ->label('Last response sent')
                            ->content(fn (?ContactMessage $record): string => $record?->responded_at?->toDayDateTimeString()
                                ?? 'No response sent yet.'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->latest();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\IconColumn::make('status')
                    ->label('')
                    ->icon(fn (string $state): string => match ($state) {
                        'unread' => 'heroicon-o-envelope',
                        'responded' => 'heroicon-o-envelope-open',
                        default => 'heroicon-o-envelope-open',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'unread' => 'danger',
                        'responded' => 'success',
                        default => 'gray',
                    })
                    ->tooltip(fn (ContactMessage $record): string => ucfirst($record->status)),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'unread' => 'danger',
                        'read' => 'gray',
                        'responded' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'unread' => 'Unread',
                        'read' => 'Read',
                        'responded' => 'Responded',
                        default => ucfirst($state),
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('responded_at')
                    ->label('Response sent')
                    ->dateTime()
                    ->placeholder('Awaiting response')
                    ->sortable(),
            ])
            ->actions([
                EditAction::make()
                    ->label('View and respond'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'unread' => 'Unread',
                        'read' => 'Read',
                        'responded' => 'Responded',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'unread' => $query->whereNull('read_at')->whereNull('responded_at'),
                            'read' => $query->whereNotNull('read_at')->whereNull('responded_at'),
                            'responded' => $query->whereNotNull('responded_at'),
                            default => $query,
                        };
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markAsRead')
                        ->label('Mark as read')
                        ->icon('heroicon-o-envelope-open')
                        ->action(function (Collection $records): void {
                            $records->each(fn (ContactMessage $record) => $record->markAsRead());

                            Notification::make()
                                ->title('Selected messages marked as read')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    // delect selected messages
                    BulkAction::make('delete')
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->action(function (Collection $records): void {
                            $records->each(fn (ContactMessage $record) => $record->delete());
                        })
                        ->requiresConfirmation()
                        ->color('danger'),
                ]),
            ])
            ->recordUrl(fn (ContactMessage $record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'edit' => EditContactMessage::route('/{record}/edit'),
        ];
    }
}
