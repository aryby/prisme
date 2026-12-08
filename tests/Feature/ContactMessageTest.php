<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessageResource\Pages\EditContactMessage;
use App\Mail\ContactMessageResponse;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_contact_message(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Sam Visitor',
            'email' => 'sam@example.com',
            'subject' => 'Question about the symposium',
            'message' => 'When does the event start?',
        ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('contact_status');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Sam Visitor',
            'email' => 'sam@example.com',
            'subject' => 'Question about the symposium',
            'message' => 'When does the event start?',
            'response' => null,
            'sent_response' => null,
        ]);
    }

    public function test_admin_can_save_and_email_a_response_to_the_contact(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $attachment = UploadedFile::fake()->createWithContent('schedule.pdf', "%PDF-1.4\n");
        $message = ContactMessage::create([
            'name' => 'Sam Visitor',
            'email' => 'sam@example.com',
            'subject' => 'Question about the symposium',
            'message' => 'When does the event start?',
        ]);

        $this->actingAs($admin)
            ->get('/admin/contact-messages')
            ->assertOk()
            ->assertSee($message->subject);

        Livewire::actingAs($admin)
            ->test(EditContactMessage::class, ['record' => $message->getRouteKey()])
            ->fillForm([
                'response' => '<p>The event <strong>starts</strong> at 9:00 AM.</p>',
                'email_attachments' => [$attachment],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $message->refresh();
        $this->assertSame('<p>The event <strong>starts</strong> at 9:00 AM.</p>', $message->response);
        $this->assertSame($message->response, $message->sent_response);
        $this->assertNotNull($message->responded_at);
        $this->assertNotNull($message->read_at);
        $this->assertSame('responded', $message->status);

        Mail::assertSent(ContactMessageResponse::class, function (ContactMessageResponse $mail) use ($attachment): bool {
            $mail->build();

            return $mail->hasTo('sam@example.com')
                && $mail->contactMessage->response === '<p>The event <strong>starts</strong> at 9:00 AM.</p>'
                && str_contains($mail->render(), '<p>The event <strong>starts</strong> at 9:00 AM.</p>')
                && $mail->hasAttachedData($attachment->getContent(), 'schedule.pdf', ['mime' => 'application/pdf']);
        });

        Livewire::actingAs($admin)
            ->test(EditContactMessage::class, ['record' => $message->getRouteKey()])
            ->fillForm(['response' => '<p>The event <strong>starts</strong> at 9:00 AM.</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        Mail::assertSent(ContactMessageResponse::class, 1);
    }

    public function test_opening_a_contact_message_marks_it_as_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $message = ContactMessage::create([
            'name' => 'Sam Visitor',
            'email' => 'sam@example.com',
            'subject' => 'Question about the symposium',
            'message' => 'When does the event start?',
        ]);

        $this->assertSame('unread', $message->status);

        Livewire::actingAs($admin)
            ->test(EditContactMessage::class, ['record' => $message->getRouteKey()]);

        $message->refresh();
        $this->assertNotNull($message->read_at);
        $this->assertSame('read', $message->status);
    }

    public function test_non_admin_cannot_access_contact_messages_in_admin_panel(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get('/admin/contact-messages')
            ->assertForbidden();
    }
}
