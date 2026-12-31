<?php

namespace App\Filament\Resources\ImportLists\RelationManagers;

use App\Models\Certificate;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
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
            Select::make('type')
                ->label('Type (propose le numéro suivant)')
                ->options(['COM' => 'COM', 'AUT' => 'AUT'])
                ->live()
                ->afterStateUpdated(fn (?string $state, Set $set) => $set('number', $this->nextNumber($state)))
                ->dehydrated(false)
                ->visibleOn('create'),
            TextInput::make('number')
                ->label('N° attestation')
                ->required()
                ->maxLength(64)
                ->unique()
                ->disabledOn('edit'),
            TextInput::make('code')
                ->label('Code de vérification')
                ->default(fn () => $this->newCode())
                ->required()
                ->maxLength(64)
                ->regex('/^[A-Z0-9-]+$/')
                ->unique()
                ->disabledOn('edit'),
            TextInput::make('full_name')->label('Nom(s)')->helperText('Plusieurs auteurs : A, B et C')->required()->maxLength(255),
            Textarea::make('title')->label('Titre ou qualité'),
            TextInput::make('issued_on')
                ->label('Date')
                ->default(fn () => $this->getOwnerRecord()->certificates()->latest('id')->value('issued_on')),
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
            ->headerActions([
                CreateAction::make()->label('Ajouter une attestation'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Vérifier')
                    ->url(fn ($record) => route('certificate.verify', $record->code))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /** Ex. SIPRISME26-COM-0046 donne SIPRISME26-COM-0047. */
    private function nextNumber(?string $type): ?string
    {
        if (! $type) {
            return null;
        }

        $last = $this->getOwnerRecord()->certificates()
            ->where('number', 'like', "%-{$type}-%")
            ->pluck('number')
            ->sort(SORT_NATURAL)
            ->last();

        if (! $last || ! preg_match('/^(.*-)(\d+)$/', $last, $m)) {
            return null;
        }

        return $m[1] . str_pad((string) ((int) $m[2] + 1), strlen($m[2]), '0', STR_PAD_LEFT);
    }

    /** Même format que le fichier : XXXX-XXXX-XXXX, sans 0, O, 1, I, L. */
    private function newCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $code = implode('-', array_map(
                fn () => implode('', array_map(
                    fn () => $alphabet[random_int(0, strlen($alphabet) - 1)],
                    range(1, 4),
                )),
                range(1, 3),
            ));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }
}