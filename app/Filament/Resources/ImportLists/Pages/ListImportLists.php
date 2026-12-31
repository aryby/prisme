<?php

namespace App\Filament\Resources\ImportLists\Pages;

use App\Filament\Resources\ImportLists\ImportListResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImportLists extends ListRecords
{
    protected static string $resource = ImportListResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle importation')];
    }
}
