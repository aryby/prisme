<?php

namespace Tests\Feature;

use App\Jobs\ResendMailToUserJob;
use App\Models\User;
use Backstage\Mails\Laravel\Models\Mail as LoggedMail;
use Backstage\Mails\Resources\MailResource\Pages\ListMails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class MailLogResendTest extends TestCase
{
    use RefreshDatabase;

    public function test_resend_modal_queues_mail_for_the_selected_users_email(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $recipient = User::factory()->create([
            'name' => 'Resend Recipient',
            'email' => 'resend-recipient@example.com',
        ]);
        $mail = $this->createLoggedMail($recipient->email);

        Livewire::actingAs($admin)
            ->test(ListMails::class)
            ->assertTableActionVisible('resend', $mail)
            ->callTableAction('resend', $mail, ['user_id' => $recipient->id])
            ->assertHasNoTableActionErrors();

        Queue::assertPushed(ResendMailToUserJob::class, fn (ResendMailToUserJob $job): bool => $job->recipient->is($recipient)
            && $job->mailable->is($mail));
    }

    public function test_resend_job_sends_only_to_the_selected_users_current_email(): void
    {
        config(['mail.default' => 'array']);

        $recipient = User::factory()->create([
            'email' => 'current-recipient@example.com',
        ]);
        $mail = $this->createLoggedMail('old-recipient@example.com');
        $mail->forceFill([
            'cc' => ['copy@example.com' => null],
            'bcc' => ['blind-copy@example.com' => null],
        ])->save();

        $recipient->update(['email' => 'updated-recipient@example.com']);

        (new ResendMailToUserJob($mail, $recipient))->handle();

        $resentMail = LoggedMail::query()
            ->where('subject', 'Original subject')
            ->where('id', '<>', $mail->getKey())
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(['updated-recipient@example.com' => null], $resentMail->to);
        $this->assertNull($resentMail->cc);
        $this->assertNull($resentMail->bcc);
        $this->assertNotNull($mail->fresh()->resent_at);
    }

    public function test_bulk_resend_queues_each_selected_email_for_the_selected_user(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $recipient = User::factory()->create();
        $mails = [
            $this->createLoggedMail('first@example.com'),
            $this->createLoggedMail('second@example.com'),
        ];

        Livewire::actingAs($admin)
            ->test(ListMails::class)
            ->callTableBulkAction('resendToUser', $mails, ['user_id' => $recipient->id])
            ->assertHasNoTableActionErrors();

        Queue::assertPushed(ResendMailToUserJob::class, 2);
    }

    private function createLoggedMail(string $recipientEmail): LoggedMail
    {
        return LoggedMail::query()->create([
            'mailer' => 'smtp',
            'from' => ['no-reply@example.com' => 'Conference'],
            'to' => [$recipientEmail => null],
            'subject' => 'Original subject',
            'html' => '<p>Original message</p>',
            'text' => 'Original message',
        ]);
    }
}
