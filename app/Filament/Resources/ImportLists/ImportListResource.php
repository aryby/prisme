<?php

namespace App\Filament\Resources\ImportLists;

use App\Models\ImportList;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImportListResource extends Resource
{
    protected static ?string $model = ImportList::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $modelLabel = 'Certificate';

    protected static ?string $pluralModelLabel = 'Certificates';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(255),
            Textarea::make('notes')->label('Notes')->rows(3),
            FileUpload::make('file')
                ->label('Fichier Excel (.xlsx)')
                ->disk('local')
                ->directory('imports')
                ->storeFileNamesIn('original_filename')
                ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                ->maxSize(5120)
                ->required()
                ->visibleOn('create')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('notes')->label('Notes')->limit(50),
                TextColumn::make('certificates_count')->label('Attestations')->counts('certificates'),
                TextColumn::make('original_filename')->label('Fichier'),
                TextColumn::make('created_at')->label('Importée le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Toutes les attestations de cette liste seront supprimées.'),
            ]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\CertificatesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImportLists::route('/'),
            'create' => Pages\CreateImportList::route('/create'),
            'edit' => Pages\EditImportList::route('/{record}/edit'),
        ];
    }
}
