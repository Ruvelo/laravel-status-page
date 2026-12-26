<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\Notifications\StatusUpdate;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

/**
 * A hidden component is never named in public, even when an incident or
 * a maintenance window affects it.
 */
class HiddenComponentsTest extends TestCase
{
    public function test_hidden_components_are_not_named_anywhere_public(): void
    {
        $api = Component::factory()->create(['name' => 'Public API']);
        $secret = Component::factory()->hidden()->create(['name' => 'Billing cluster']);
        $incident = StatusPage::openIncident('Errors', 'Looking.', 'partial_outage', [$api, $secret]);
        $past = StatusPage::openIncident('Earlier errors', 'Looking.', 'degraded', [$api, $secret], startedAt: now()->subDays(2));
        StatusPage::resolve($past);
        StatusPage::scheduleMaintenance('Upgrade', null, now()->addDay(), now()->addDay()->addHour(), [$api, $secret]);

        $json = $this->getJson('/status.json')->assertOk()
            ->assertJsonCount(1, 'incidents.0.components')
            ->assertJsonPath('incidents.0.components.0.name', 'Public API')
            ->assertJsonCount(1, 'maintenances.0.components');
        $this->assertStringNotContainsString('Billing cluster', (string) $json->getContent());

        foreach (['/status', '/status/history', '/status/incidents/'.$incident->id, '/status/feed.atom', '/status/feed.rss'] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('Public API', $html, $url);
            $this->assertStringNotContainsString('Billing cluster', $html, $url);
        }
    }

    public function test_subscriber_emails_leave_hidden_components_out(): void
    {
        config(['status-page.subscriptions.enabled' => true]);
        Notification::fake();
        $subscriber = Subscriber::query()->create(['email' => 'ada@example.com', 'confirmed_at' => now()]);
        $api = Component::factory()->create(['name' => 'Public API']);
        $secret = Component::factory()->hidden()->create(['name' => 'Billing cluster']);

        StatusPage::openIncident('Errors', 'Looking.', 'partial_outage', [$api, $secret]);

        Notification::assertSentTo($subscriber, StatusUpdate::class, function (StatusUpdate $notification) use ($subscriber): bool {
            $mail = implode("\n", $notification->toMail($subscriber)->introLines);

            return str_contains($mail, 'Public API') && ! str_contains($mail, 'Billing cluster');
        });
    }
}
