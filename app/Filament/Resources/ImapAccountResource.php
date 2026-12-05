<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ImapAccountResource\Pages\CreateImapAccount;
use App\Filament\Resources\ImapAccountResource\Pages\EditImapAccount;
use App\Filament\Resources\ImapAccountResource\Pages\ListImapAccounts;
use App\Models\ImapAccount;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ImapAccountResource extends Resource
{
    protected static ?string $model = ImapAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-at-symbol';

    protected static string|\UnitEnum|null $navigationGroup = 'Emails';

    protected static ?string $navigationLabel = 'Boîtes de réception';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Compte e-mail')
                    ->description('Le mot de passe est chiffré avant son enregistrement. Pour Namecheap Private Email, utilisez mail.privateemail.com, port 993 et SSL.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nom affiché')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Adresse e-mail')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('host')
                            ->label('Serveur IMAP')
                            ->default('mail.privateemail.com')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('port')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->default(993)
                            ->required(),
                        Select::make('encryption')
                            ->label('Chiffrement')
                            ->options([
                                'ssl' => 'SSL',
                                'tls' => 'TLS',
                            ])
                            ->default('ssl')
                            ->required(),
                        TextInput::make('username')
                            ->label('Identifiant IMAP')
                            ->helperText('Généralement l’adresse e-mail complète.')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('password')
                            ->label('Mot de passe IMAP')
                            ->password()
                            ->revealable()
                            ->required(fn (?ImapAccount $record): bool => $record === null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Laissez vide lors de la modification pour conserver le mot de passe actuel.')
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Adresse')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('host')
                    ->label('Serveur IMAP'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Ajouté le')
                    ->dateTime(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImapAccounts::route('/'),
            'create' => CreateImapAccount::route('/create'),
            'edit' => EditImapAccount::route('/{record}/edit'),
        ];
    }
}
