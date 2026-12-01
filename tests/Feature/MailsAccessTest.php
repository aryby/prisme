<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_mail_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/mails')
            ->assertOk();
    }

    public function test_authors_and_reviewers_cannot_access_the_mail_log(): void
    {
        foreach (['author', 'reviewer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/admin/mails')
                ->assertForbidden();
        }
    }
}
