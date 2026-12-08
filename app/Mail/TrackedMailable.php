<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

abstract class TrackedMailable extends Mailable
{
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
        return new Headers(text: BackstageMailHeaders::forMailer());
    }
}
