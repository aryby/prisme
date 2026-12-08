<?php

namespace Tests\Feature;

use App\Filament\Pages\EditAdminEmailSignature;
use App\Filament\Resources\PaperResource\Pages\ListPapers;
use App\Mail\AdminUserMessage;
use App\Models\Paper;
use App\Models\User;
use App\Models\UserEmailMessage;
use Backstage\Mails\Laravel\Models\Mail as LoggedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PaperAuthorEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_email_uses_the_admin_editable_signature(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['role' => 'author']);
        $this->assertDatabaseHas('page_contents', ['key' => 'emails.admin-user-message.signature']);

        Livewire::actingAs($admin)
            ->test(EditAdminEmailSignature::class)
            ->fillForm(['signature' => "Kind regards,\nAlex Smith"])
            ->call('save')
            ->assertHasNoFormErrors();

        $html = (new AdminUserMessage($author, 'Paper update', 'Your paper was received.'))->render();

        $this->assertStringContainsString('Kind regards,<br', $html);
        $this->assertStringContainsString('Alex Smith', $html);
    }

    public function test_paper_rich_editor_email_renders_html_and_plain_text_emails_remain_escaped(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $richHtml = (new AdminUserMessage(
            $author,
            'Paper update',
            '<p>Review <strong>complete</strong>.</p>',
            messageIsHtml: true,
        ))->render();

        $plainText = (new AdminUserMessage(
            $author,
            'Account update',
            '<script>alert("no")</script>',
        ))->render();

        $this->assertStringContainsString('<p>Review <strong>complete</strong>.</p>', $richHtml);
        $this->assertStringContainsString('&lt;script&gt;', $plainText);
        $this->assertStringNotContainsString('<script>', $plainText);
    }

    public function test_admin_author_emails_are_logged_as_sent(): void
    {
        config(['mail.default' => 'array']);

        $author = User::factory()->create(['role' => 'author']);

        Mail::to($author->email)->send(
            new AdminUserMessage($author, 'Paper update', 'Your paper was received.'),
        );

        $loggedMail = LoggedMail::query()->sole();

        $this->assertSame('Sent', $loggedMail->status);
        $this->assertNotNull($loggedMail->sent_at);
        $this->assertNotEmpty($loggedMail->uuid);
        $this->assertArrayHasKey($author->email, $loggedMail->to);
    }

    public function test_opening_admin_email_pixel_records_an_open_event(): void
    {
        config(['mail.default' => 'array']);

        $author = User::factory()->create(['role' => 'author']);

        Mail::to($author->email)->send(
            new AdminUserMessage($author, 'Paper update', 'Your paper was received.'),
        );

        $loggedMail = LoggedMail::query()->sole();
        $openUrl = route('mail.open', ['uuid' => $loggedMail->uuid]);

        $this->assertStringContainsString($openUrl, $loggedMail->html);

        $this->get($openUrl)
            ->assertOk()
            ->assertHeader('content-type', 'image/gif');

        $loggedMail->refresh();
        $this->assertSame(1, $loggedMail->opens);
        $this->assertNotNull($loggedMail->last_opened_at);
        $this->assertDatabaseHas('mail_events', [
            'mail_id' => $loggedMail->id,
            'type' => 'opened',
        ]);
    }

    public function test_admin_can_open_the_author_email_modal_and_send_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['role' => 'author']);
        $paper = $this->createPaper($author);
        $image = UploadedFile::fake()->image('diagram.png');

        Livewire::actingAs($admin)
            ->test(ListPapers::class)
            ->assertTableActionVisible('emailAuthorFromTable', $paper)
            ->mountTableAction('emailAuthorFromTable', $paper)
            ->assertFormFieldExists('subject')
            ->assertFormFieldExists('message')
            ->fillForm([
                'subject' => 'Paper update',
                'message' => 'There is an update about your paper.',
                'attachments' => [$image],
            ])
            ->callMountedTableAction()
            ->assertHasNoActionErrors();

        Mail::assertSent(AdminUserMessage::class, function (AdminUserMessage $mail) use ($author, $image): bool {
            $mail->build();

            return $mail->hasTo($author->email)
                && $mail->messageSubject === 'Paper update'
                && $mail->messageBody === '<p>There is an update about your paper.</p>'
                && $mail->messageIsHtml
                && $mail->hasAttachedData($image->getContent(), 'diagram.png', ['mime' => 'image/png']);
        });

        $this->assertDatabaseHas('user_email_messages', [
            'user_id' => $author->id,
            'sent_by' => $admin->id,
            'recipient_email' => $author->email,
            'subject' => 'Paper update',
            'body' => '<p>There is an update about your paper.</p>',
        ]);
    }

    public function test_bulk_email_sends_once_per_unique_selected_author_and_saves_each_history(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $firstAuthor = User::factory()->create(['role' => 'author']);
        $secondAuthor = User::factory()->create(['role' => 'author']);
        $papers = [
            $this->createPaper($firstAuthor),
            $this->createPaper($firstAuthor, 'Second paper'),
            $this->createPaper($secondAuthor, 'Third paper'),
        ];

        Livewire::actingAs($admin)
            ->test(ListPapers::class)
            ->callTableBulkAction('emailAuthors', $papers, [
                'subject' => 'Bulk update',
                'message' => 'An update for selected authors.',
            ])
            ->assertHasNoActionErrors();

        Mail::assertSent(AdminUserMessage::class, 2);
        Mail::assertSent(AdminUserMessage::class, fn (AdminUserMessage $mail): bool => $mail->hasTo($firstAuthor->email));
        Mail::assertSent(AdminUserMessage::class, fn (AdminUserMessage $mail): bool => $mail->hasTo($secondAuthor->email));

        $this->assertSame(2, UserEmailMessage::query()->where('sent_by', $admin->id)->count());
        $this->assertDatabaseHas('user_email_messages', [
            'user_id' => $firstAuthor->id,
            'sent_by' => $admin->id,
            'recipient_email' => $firstAuthor->email,
            'subject' => 'Bulk update',
            'body' => '<p>An update for selected authors.</p>',
        ]);
        $this->assertDatabaseHas('user_email_messages', [
            'user_id' => $secondAuthor->id,
            'sent_by' => $admin->id,
            'recipient_email' => $secondAuthor->email,
            'subject' => 'Bulk update',
            'body' => '<p>An update for selected authors.</p>',
        ]);
    }

    private function createPaper(User $author, string $title = 'Email test paper'): Paper
    {
        return Paper::create([
            'author_id' => $author->id,
            'title' => $title,
            'abstract' => 'Test abstract.',
            'keywords' => 'email, test',
            'track' => 'AI',
            'submission_option' => 'full_submission',
            'status' => 'under_review',
        ]);
    }
}
