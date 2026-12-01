<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MailOpenTrackingResource\Pages\ListMailOpenTrackings;
use App\Models\MailOpenTracking;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MailOpenTrackingResource extends Resource
{
    protected static ?string $model = MailOpenTracking::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static string|\UnitEnum|null $navigationGroup = 'System Management';

    protected static ?string $navigationLabel = 'Email Open Tracking';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Recipient')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject')
                    ->searchable()
                    ->placeholder('No subject'),
                Tables\Columns\TextColumn::make('sent_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('opens')
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_opened_at')
                    ->label('First opened')
                    ->dateTime()
                    ->placeholder('Not opened'),
                Tables\Columns\TextColumn::make('last_opened_at')
                    ->label('Last opened')
                    ->dateTime()
                    ->placeholder('Not opened'),
            ])
            ->defaultSort('sent_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailOpenTrackings::route('/'),
        ];
    }
}
