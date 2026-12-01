<?php

namespace App\Jobs;

use App\Models\User;
use Backstage\Mails\Laravel\Models\Mail as LoggedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class ResendMailToUserJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly LoggedMail $mailable,
        public readonly User $recipient,
    ) {}

    public function handle(): void
    {
        Mail::send([], [], function (Message $message): void {
            $message
                ->html($this->mailable->html ?? '')
                ->text($this->mailable->text ?? '')
                ->subject($this->mailable->subject ?? '')
                ->to($this->recipient->email);

            $from = $this->mailable->from ?? [];

            if ($from !== []) {
                $message->from(array_key_first($from), reset($from));
            }

            if ($this->mailable->reply_to) {
                $message->replyTo($this->mailable->reply_to);
            }

            foreach ($this->mailable->attachments as $attachment) {
                $message->attachData(
                    $attachment->file_data ?? $attachment->fileData ?? '',
                    $attachment->file_name ?? $attachment->filename ?? '',
                    ['mime' => $attachment->mime_type ?? $attachment->mime ?? ''],
                );
            }
        });

        $this->mailable->forceFill(['resent_at' => now()])->save();
    }
}
