<?php

namespace App\Filament\Resources\ImportLists\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CertificatesRelationManager extends RelationManager
{
    protected static string $relationship = 'certificates';

    protected static ?string $title = 'Attestations';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('full_name')->label('Nom(s)')->required()->maxLength(255),
            Textarea::make('title')->label('Titre ou qualité'),
            TextInput::make('issued_on')->label('Date'),
            Toggle::make('is_revoked')->label('Attestation révoquée'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('N°')->searchable()->sortable(),
                TextColumn::make('full_name')->label('Nom(s)')->searchable()->wrap(),
                TextColumn::make('title')->label('Titre ou qualité')->searchable()->limit(60),
                TextColumn::make('code')->label('Code')->searchable()->copyable(),
                IconColumn::make('is_revoked')->label('Révoquée')->boolean(),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Vérifier')
                    ->url(fn ($record) => route('certificate.verify', $record->code))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }
}
