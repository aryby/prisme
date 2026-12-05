<?php

namespace Tests\Feature;

use App\Filament\Pages\NamecheapInbox;
use App\Filament\Resources\ImapAccountResource\Pages\CreateImapAccount;
use App\Models\ImapAccount;
use App\Models\User;
use App\Services\ImapInboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ImapInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_imap_inbox_and_manage_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/namecheap-inbox')
            ->assertOk()
            ->assertSee('Boîte de réception IMAP');

        $this->actingAs($admin)
            ->get('/admin/imap-accounts')
            ->assertOk()
            ->assertSee('Boîtes de réception');

        Livewire::actingAs($admin)
            ->test(CreateImapAccount::class)
            ->fillForm([
                'name' => 'Support',
                'email' => 'support@example.com',
                'host' => 'mail.privateemail.com',
                'port' => 993,
                'encryption' => 'ssl',
                'username' => 'support@example.com',
                'password' => 'mailbox-secret',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('mailbox-secret', ImapAccount::query()->where('email', 'support@example.com')->firstOrFail()->password);
    }

    public function test_non_admin_cannot_access_the_imap_inbox_or_accounts(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get('/admin/namecheap-inbox')
            ->assertForbidden();

        $this->actingAs($author)
            ->get('/admin/imap-accounts')
            ->assertForbidden();
    }

    public function test_selecting_a_mailbox_enables_the_load_messages_button(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $account = ImapAccount::query()->create([
            'name' => 'Support',
            'email' => 'support@example.com',
            'host' => 'mail.privateemail.com',
            'port' => 993,
            'encryption' => 'ssl',
            'username' => 'support@example.com',
            'password' => 'mailbox-secret',
        ]);

        $component = Livewire::actingAs($admin)->test(NamecheapInbox::class);

        $component
            ->assertSeeHtml('wire:model.live="accountId"')
            ->assertSeeHtml('disabled="disabled"')
            ->set('accountId', $account->id)
            ->assertDontSeeHtml('disabled="disabled"');
    }

    public function test_read_and_unread_messages_have_distinct_status_icons(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(NamecheapInbox::class)
            ->set('messages', [
                [
                    'uid' => 101,
                    'subject' => 'Unread message',
                    'from' => 'sender@example.com',
                    'date' => '2026-12-05 10:00:00',
                    'seen' => false,
                ],
                [
                    'uid' => 102,
                    'subject' => 'Read message',
                    'from' => 'sender@example.com',
                    'date' => '2026-12-05 09:00:00',
                    'seen' => true,
                ],
            ])
            ->assertSee("content: 'Non lu'", false)
            ->assertSee("content: 'Lu'", false)
            ->assertSee('fi-color-primary')
            ->assertSee('fill="currentColor"', false)
            ->assertSee('stroke="currentColor"', false);
    }

    public function test_clicking_a_message_opens_its_details_in_a_new_tab(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $account = ImapAccount::query()->create([
            'name' => 'Support',
            'email' => 'support@example.com',
            'host' => 'mail.privateemail.com',
            'port' => 993,
            'encryption' => 'ssl',
            'username' => 'support@example.com',
            'password' => 'mailbox-secret',
        ]);

        Livewire::actingAs($admin)
            ->test(NamecheapInbox::class)
            ->set('accountId', $account->id)
            ->set('messages', [[
                'uid' => 123,
                'subject' => 'Inbox test subject',
                'from' => 'sender@example.com',
                'date' => '2026-12-05 10:00:00',
                'seen' => false,
            ]])
            ->assertSeeHtml('target="_blank"')
            ->assertSeeHtml('messageUid=123');

        $this->mock(ImapInboxService::class)
            ->shouldReceive('message')
            ->once()
            ->withArgs(fn (ImapAccount $record, int $uid): bool => $record->is($account) && $uid === 123)
            ->andReturn([
                'subject' => 'Inbox test subject',
                'from' => 'sender@example.com',
                'to' => 'support@example.com',
                'date' => '2026-12-05 10:00:00',
                'body' => 'Message opened from the new tab.',
            ]);

        $this->actingAs($admin)
            ->get(route('filament.admin.pages.namecheap-inbox', [
                'accountId' => $account->id,
                'messageUid' => 123,
            ]))
            ->assertOk()
            ->assertSee('Message opened from the new tab.');
    }

    public function test_mailbox_password_is_encrypted_in_the_database(): void
    {
        $account = ImapAccount::query()->create([
            'name' => 'Support',
            'email' => 'support@example.com',
            'host' => 'mail.privateemail.com',
            'port' => 993,
            'encryption' => 'ssl',
            'username' => 'support@example.com',
            'password' => 'mailbox-secret',
        ]);

        $storedPassword = DB::table('imap_accounts')
            ->where('id', $account->id)
            ->value('password');

        $this->assertNotSame('mailbox-secret', $storedPassword);
        $this->assertSame('mailbox-secret', $account->fresh()->password);
    }
}
