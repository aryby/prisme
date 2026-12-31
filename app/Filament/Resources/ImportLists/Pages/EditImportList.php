<?php

namespace App\Filament\Resources\ImportLists\Pages;

use App\Filament\Resources\ImportLists\ImportListResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditImportList extends EditRecord
{
    protected static string $resource = ImportListResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
