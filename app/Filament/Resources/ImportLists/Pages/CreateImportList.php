<?php

namespace App\Filament\Resources\ImportLists\Pages;

use App\Filament\Resources\ImportLists\ImportListResource;
use App\Models\ImportList;
use App\Services\CertificateImporter;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateImportList extends CreateRecord
{
    protected static string $resource = ImportListResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return DB::transaction(function () use ($data) {
                $list = ImportList::create($data);

                app(CertificateImporter::class)
                    ->import($list, Storage::disk('local')->path($data['file']));

                return $list;
            });
        } catch (\RuntimeException | \PhpOffice\PhpSpreadsheet\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Importation annulée')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
