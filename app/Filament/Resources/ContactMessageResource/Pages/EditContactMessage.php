<?php

namespace App\Filament\Resources\ContactMessageResource\Pages;

use App\Filament\Resources\ContactMessageResource;
use App\Mail\ContactMessageResponse as ContactMessageResponseMail;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;
use Filament\Actions\Action;
use Illuminate\Http\UploadedFile;

class EditContactMessage extends EditRecord
{
    protected static string $resource = ContactMessageResource::class;

    /** @var list<UploadedFile> */
    protected array $emailAttachments = [];

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Send response');
    }

    protected function afterFill(): void
    {
        $this->record->markAsRead();
    }

    protected function afterSave(): void
    {
        if (blank($this->record->response)
            || $this->record->response === $this->record->sent_response) {
            return;
        }

        Mail::to($this->record->email)->send(
            new ContactMessageResponseMail($this->record, $this->emailAttachments),
        );

        $this->record->forceFill([
            'sent_response' => $this->record->response,
            'responded_at' => now(),
            'read_at' => $this->record->read_at ?? now(),
        ])->save();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->emailAttachments = $data['email_attachments'] ?? [];
        unset($data['email_attachments']);

        return $data;
    }
}
