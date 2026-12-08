<?php

namespace App\Mail;

use Backstage\Mails\Laravel\Actions\AttachUuid;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Illuminate\Support\Str;

abstract class TrackedMailable extends Mailable
{
    protected ?string $openTrackingUuid = null;

    /**
     * @param  list<UploadedFile>  $files
     */
    protected function attachUploadedFiles(array $files): static
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                throw new InvalidArgumentException('Email attachments must be uploaded files.');
            }

            $this->attachData(
                $file->get(),
                $file->getClientOriginalName(),
                ['mime' => $file->getMimeType()],
            );
        }

        return $this;
    }

    public function headers(): Headers
    {
        return new Headers(text: BackstageMailHeaders::forMailer(uuid: $this->getOpenTrackingUuid()));
    }

    protected function openTrackingUrl(): ?string
    {
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport") ?? $mailer;

        if ((new AttachUuid)->shouldTrackMails($transport)) {
            return null;
        }

        return route('mail.open', ['uuid' => $this->getOpenTrackingUuid()]);
    }

    private function getOpenTrackingUuid(): string
    {
        return $this->openTrackingUuid ??= (string) Str::uuid();
    }
}
