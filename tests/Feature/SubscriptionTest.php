<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Ruvelo\StatusPage\Jobs\SendWebhook;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\Notifications\ConfirmSubscription;
use Ruvelo\StatusPage\Notifications\StatusUpdate;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class SubscriptionTest extends TestCase
{
    public function test_subscriptions_are_off_by_default(): void
    {
        $this->get('/status')->assertDontSee('Get updates by email');
        $this->post('/status/subscribe', ['email' => 'ada@example.com'])->assertNotFound();
    }

    public function test_subscribing_sends_a_confirmation_and_nothing_else(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();

        $this->get('/status')->assertSee('Get updates by email');
        $this->post('/status/subscribe', ['email' => 'Ada@Example.com'])
            ->assertRedirect('/status#subscribe')
            ->assertSessionHas('status-page.status');

        $subscriber = Subscriber::query()->sole();
        $this->assertSame('ada@example.com', $subscriber->email);
        $this->assertNull($subscriber->confirmed_at);
        Notification::assertSentTo($subscriber, ConfirmSubscription::class);

        StatusPage::openIncident('Down', 'Down.');
        Notification::assertNotSentTo($subscriber, StatusUpdate::class);
    }

    public function test_signing_up_again_resends_the_link_only_after_a_cooldown(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();

        StatusPage::subscribe('ada@example.com');
        StatusPage::subscribe('Ada@example.com');
        StatusPage::subscribe('ada@example.com');
        $subscriber = Subscriber::query()->sole();
        Notification::assertSentToTimes($subscriber, ConfirmSubscription::class, 1);

        $this->travel(301)->seconds();
        StatusPage::subscribe('ada@example.com');
        Notification::assertSentToTimes($subscriber, ConfirmSubscription::class, 2);
    }

    public function test_the_cooldown_can_be_turned_off(): void
    {
        config(['status-page.subscriptions.enabled' => true, 'status-page.subscriptions.resend_after' => 0]);
        Notification::fake();

        StatusPage::subscribe('ada@example.com');
        StatusPage::subscribe('ada@example.com');

        Notification::assertSentToTimes(Subscriber::query()->sole(), ConfirmSubscription::class, 2);
    }

    public function test_the_confirmation_email_is_queued(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new ConfirmSubscription);
    }

    public function test_unconfirmed_sign_ups_are_kept_unless_pruning_is_on(): void
    {
        $old = Subscriber::query()->create(['email' => 'old@example.com']);
        $old->forceFill(['created_at' => Carbon::now()->subDays(40)])->save();
        $confirmed = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now()]);
        $confirmed->forceFill(['created_at' => Carbon::now()->subDays(40)])->save();
        Subscriber::query()->create(['email' => 'new@example.com']);

        $this->artisan('model:prune', ['--model' => [Subscriber::class]])->assertSuccessful();
        $this->assertSame(3, Subscriber::query()->count());

        config(['status-page.subscriptions.prune_unconfirmed_after_days' => 30]);
        $this->artisan('model:prune', ['--model' => [Subscriber::class]])->assertSuccessful();
        $this->assertEqualsCanonicalizing(['ada@example.com', 'new@example.com'], Subscriber::query()->pluck('email')->all());
    }

    public function test_confirming_through_the_signed_link(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();
        $subscriber = StatusPage::subscribe('ada@example.com');

        $this->get('/status/subscribers/'.$subscriber->id.'/confirm')->assertForbidden();

        $url = $subscriber->confirmUrl();
        $this->get($url)->assertOk()->assertSee('Send status updates for Halyard to ada@example.com?');
        $this->assertNull($subscriber->refresh()->confirmed_at, 'Opening the link changes nothing.');

        $this->post($url)->assertRedirect('/status');
        $this->assertNotNull($subscriber->refresh()->confirmed_at);
    }

    public function test_confirmed_subscribers_hear_about_incidents_and_maintenance(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();
        $confirmed = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now(), 'locale' => 'fr']);
        $pending = Subscriber::query()->create(['email' => 'bob@example.com']);

        $incident = StatusPage::openIncident('API down', 'Looking.');
        StatusPage::resolve($incident);
        StatusPage::scheduleMaintenance('Upgrade', null, now()->addDay(), now()->addDay()->addHour());

        Notification::assertSentToTimes($confirmed, StatusUpdate::class, 3);
        Notification::assertNotSentTo($pending, StatusUpdate::class);
    }

    public function test_the_email_reads_well_in_the_subscribers_language(): void
    {
        $subscriber = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now(), 'locale' => 'fr']);
        $incident = StatusPage::openIncident('API en panne', 'Nous enquêtons.');
        $update = $incident->updates->firstOrFail();

        app()->setLocale('fr');
        $mail = (new StatusUpdate($incident, $update))->toMail($subscriber);

        $this->assertSame('[Halyard] En cours d\'analyse: API en panne', $mail->subject);
        $this->assertContains('Nous enquêtons.', $mail->introLines);
        $this->assertSame($incident->url(), $mail->actionUrl);
        $this->assertStringContainsString('/unsubscribe?signature=', implode("\n", $mail->outroLines));
    }

    public function test_unsubscribing(): void
    {
        $subscriber = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now()]);
        $url = $subscriber->unsubscribeUrl();

        $this->get($url)->assertOk()->assertSee('Stop sending status updates');
        $this->post($url)->assertRedirect('/status');

        $this->assertSame(0, Subscriber::query()->count());
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();

        $this->post('/status/subscribe', ['email' => 'bot@example.com', 'website' => 'http://spam'])->assertRedirect();

        $this->assertSame(0, Subscriber::query()->count());
    }

    public function test_managers_can_see_and_remove_subscribers(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        $subscriber = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now()]);

        $this->actingAs($this->admin())->get('/status/manage/subscribers')->assertOk()->assertSee('ada@example.com');
        $this->delete('/status/manage/subscribers/'.$subscriber->id)->assertRedirect();

        $this->assertSame(0, Subscriber::query()->count());
    }

    public function test_webhooks_get_each_event(): void
    {
        config(['status-page.webhooks' => ['https://hooks.example.com/status', 'not a url']]);
        Http::fake();

        $incident = StatusPage::openIncident('API down', 'Looking.');
        StatusPage::resolve($incident);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://hooks.example.com/status'
            && $request['event'] === 'incident.created'
            && $request['incident']['title'] === 'API down'
            && $request['page']['name'] === 'Halyard');
        Http::assertSent(fn ($request) => $request['event'] === 'incident.resolved');
    }

    public function test_webhooks_are_queued(): void
    {
        config(['status-page.webhooks' => ['https://hooks.example.com/status']]);
        Bus::fake([SendWebhook::class]);

        StatusPage::scheduleMaintenance('Upgrade', null, now()->addDay(), now()->addDay()->addHour());

        Bus::assertDispatched(SendWebhook::class, fn (SendWebhook $job) => $job->payload['event'] === 'maintenance.scheduled');
    }

    public function test_signed_links_cant_be_forged(): void
    {
        $subscriber = Subscriber::query()->create(['email' => 'ada@example.com']);
        $other = Subscriber::query()->create(['email' => 'bob@example.com']);
        $url = str_replace('/subscribers/'.$subscriber->id.'/', '/subscribers/'.$other->id.'/', URL::signedRoute('status-page.subscribers.unsubscribe', ['subscriber' => $subscriber->id]));

        $this->post($url)->assertForbidden();
        $this->assertSame(2, Subscriber::query()->count());
    }
}
