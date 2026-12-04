<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BackstageResetPassword;
use Backstage\Mails\Laravel\Models\Mail as LoggedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_notification_is_logged_as_sent_by_backstage(): void
    {
        config(['mail.default' => 'array']);

        $user = User::factory()->create(['email' => 'author@example.com']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.');

        $loggedMail = LoggedMail::query()->sole();

        $this->assertSame('Sent', $loggedMail->status);
        $this->assertNotNull($loggedMail->sent_at);
        $this->assertNotEmpty($loggedMail->uuid);
        $this->assertArrayHasKey($user->email, $loggedMail->to);
    }

    public function test_verification_email_is_logged_as_sent_by_backstage(): void
    {
        config(['mail.default' => 'array']);

        $user = User::factory()->create(['email' => 'author@example.com']);

        $user->sendEmailVerificationNotification();

        $loggedMail = LoggedMail::query()->sole();

        $this->assertSame('Sent', $loggedMail->status);
        $this->assertNotNull($loggedMail->sent_at);
        $this->assertNotEmpty($loggedMail->uuid);
        $this->assertArrayHasKey($user->email, $loggedMail->to);
    }

    public function test_user_can_request_a_reset_link_and_reset_their_password(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'author@example.com']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(route('password.email'));

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.');

        $token = null;
        Notification::assertSentTo($user, BackstageResetPassword::class, function (BackstageResetPassword $notification) use (&$token, $user): bool {
            $token = $notification->token;

            return $notification->toMail($user)->actionUrl === route('password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
            ]);
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Reset your password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_reset_link_request_does_not_disclose_unknown_emails(): void
    {
        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.');
    }

    public function test_throttled_reset_link_request_does_not_claim_a_link_was_sent(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'author@example.com']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'email' => 'Please wait before requesting another password reset link.',
            ])
            ->assertSessionMissing('status');
    }
}
