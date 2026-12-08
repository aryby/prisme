<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Http\UploadedFile;

class AdminUserMessage extends TrackedMailable
{
    /** @param list<UploadedFile> $emailAttachments */
    public function __construct(
        public User $user,
        public string $messageSubject,
        public string $messageBody,
        public bool $messageIsHtml = false,
        public array $emailAttachments = [],
    ) {}

    public function build(): self
    {
        return $this
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->messageSubject)
            ->view('emails.admin-user-message', [
                'user' => $this->user,
                'messageBody' => $this->messageBody,
                'messageIsHtml' => $this->messageIsHtml,
                'openTrackingUrl' => $this->openTrackingUrl(),
            ])
            ->attachUploadedFiles($this->emailAttachments);
    }
}
