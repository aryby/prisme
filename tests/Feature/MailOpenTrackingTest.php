<?php

namespace Tests\Feature;

use App\Listeners\AddMailOpenTrackingPixel;
use App\Listeners\MarkMailOpenTrackingSent;
use App\Models\MailOpenTracking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage as SymfonySentMessage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class MailOpenTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('https://siprisme.test');
        URL::forceScheme('https');
    }

    public function test_pixel_is_added_only_for_a_verified_recipient_who_opted_in(): void
    {
        $recipient = User::factory()->create([
            'email_verified_at' => now(),
            'email_open_tracking' => true,
        ]);
        $message = (new Email)
            ->to($recipient->email)
            ->subject('Submission update')
            ->html('<p>Your submission was received.</p>');

        app(AddMailOpenTrackingPixel::class)->handle(new MessageSending($message, [
            'mailer' => 'smtp',
        ]));

        $tracking = MailOpenTracking::query()->sole();

        $this->assertStringContainsString(
            route('mail-open.pixel', ['token' => $tracking->token]),
            $message->getHtmlBody(),
        );
    }

    public function test_pixel_is_not_added_without_recipient_opt_in(): void
    {
        $recipient = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $message = (new Email)
            ->to($recipient->email)
            ->html('<p>Your submission was received.</p>');

        app(AddMailOpenTrackingPixel::class)->handle(new MessageSending($message, [
            'mailer' => 'smtp',
        ]));

        $this->assertSame('<p>Your submission was received.</p>', $message->getHtmlBody());
        $this->assertDatabaseCount('mail_open_trackings', 0);
    }

    public function test_pixel_is_not_added_for_the_log_mailer(): void
    {
        $recipient = User::factory()->create([
            'email_verified_at' => now(),
            'email_open_tracking' => true,
        ]);
        $message = (new Email)
            ->to($recipient->email)
            ->html('<p>Your submission was received.</p>');

        app(AddMailOpenTrackingPixel::class)->handle(new MessageSending($message, [
            'mailer' => 'log',
        ]));

        $this->assertSame('<p>Your submission was received.</p>', $message->getHtmlBody());
        $this->assertDatabaseCount('mail_open_trackings', 0);
    }

    public function test_tracking_record_is_marked_sent_after_transport_succeeds(): void
    {
        $recipient = User::factory()->create([
            'email_verified_at' => now(),
            'email_open_tracking' => true,
        ]);
        $tracking = MailOpenTracking::query()->create([
            'token' => (string) Str::uuid(),
            'user_id' => $recipient->id,
        ]);
        $message = (new Email)
            ->from('mail@example.com')
            ->to($recipient->email)
            ->text('Your submission was received.');
        $message->getHeaders()->addTextHeader('X-Prisme-Open-Tracking', $tracking->token);
        $sentMessage = new SentMessage(new SymfonySentMessage($message, Envelope::create($message)));

        app(MarkMailOpenTrackingSent::class)->handle(new MessageSent($sentMessage));

        $this->assertNotNull($tracking->fresh()->sent_at);
    }

    public function test_pixel_returns_an_uncached_image_and_records_open_only_while_opted_in(): void
    {
        $recipient = User::factory()->create([
            'email_verified_at' => now(),
            'email_open_tracking' => true,
        ]);
        $tracking = MailOpenTracking::query()->create([
            'token' => (string) Str::uuid(),
            'user_id' => $recipient->id,
            'sent_at' => now(),
        ]);

        $response = $this->get(route('mail-open.pixel', ['token' => $tracking->token]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'image/gif');
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));

        $this->assertDatabaseHas('mail_open_trackings', [
            'id' => $tracking->id,
            'opens' => 1,
        ]);

        $recipient->update(['email_open_tracking' => false]);

        $this->get(route('mail-open.pixel', ['token' => $tracking->token]))->assertOk();

        $this->assertDatabaseHas('mail_open_trackings', [
            'id' => $tracking->id,
            'opens' => 1,
        ]);
    }

    public function test_only_admins_can_view_open_tracking_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/mail-open-trackings')
            ->assertOk();

        foreach (['author', 'reviewer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/admin/mail-open-trackings')
                ->assertForbidden();
        }
    }
}
