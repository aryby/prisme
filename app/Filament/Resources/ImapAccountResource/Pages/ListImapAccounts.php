<?php

namespace App\Filament\Resources\ImapAccountResource\Pages;

use App\Filament\Resources\ImapAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImapAccounts extends ListRecords
{
    protected static string $resource = ImapAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
