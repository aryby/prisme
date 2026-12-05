<?php

namespace App\Filament\Resources\ImapAccountResource\Pages;

use App\Filament\Resources\ImapAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditImapAccount extends EditRecord
{
    protected static string $resource = ImapAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
