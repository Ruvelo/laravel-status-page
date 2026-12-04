<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Routing\RouteCollection;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class FeedTest extends TestCase
{
    public function test_the_json_describes_the_page_for_embedding(): void
    {
        $api = Component::factory()->inGroup('Core')->create(['name' => 'API', 'check_url' => 'https://internal.example/health']);
        Component::factory()->hidden()->create(['name' => 'Hidden']);
        StatusPage::openIncident('Errors', 'Looking.', 'partial_outage', [$api]);
        Maintenance::factory()->create(['title' => 'Upgrade']);

        $response = $this->getJson('/status.json')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('page.name', 'Halyard')
            ->assertJsonPath('page.url', 'http://localhost/status')
            ->assertJsonPath('status.indicator', 'partial_outage')
            ->assertJsonPath('status.description', 'Some systems are down')
            ->assertJsonCount(1, 'components')
            ->assertJsonPath('components.0.name', 'API')
            ->assertJsonPath('components.0.group', 'Core')
            ->assertJsonPath('components.0.status', 'partial_outage')
            ->assertJsonPath('components.0.status_label', 'Partial outage')
            ->assertJsonPath('incidents.0.title', 'Errors')
            ->assertJsonPath('incidents.0.state', 'investigating')
            ->assertJsonPath('incidents.0.components.0.status', 'partial_outage')
            ->assertJsonPath('incidents.0.updates.0.body', 'Looking.')
            ->assertJsonPath('maintenances.0.title', 'Upgrade')
            ->assertJsonPath('maintenances.0.state', 'scheduled');

        $this->assertStringNotContainsString('internal.example', (string) $response->getContent(), 'Check URLs stay private.');
    }

    public function test_the_json_can_be_turned_off(): void
    {
        config(['status-page.json.enabled' => false]);
        $this->refreshRoutes();

        $this->get('/status.json')->assertNotFound();
        $this->get('/status')->assertOk()->assertDontSee('>JSON<', false);
    }

    public function test_the_atom_feed_lists_incidents_and_maintenance(): void
    {
        $incident = StatusPage::openIncident('Login errors', "Line one\nLine <two>");
        Maintenance::factory()->create(['title' => 'Database upgrade']);

        $response = $this->get('/status/feed.atom')->assertOk();

        $this->assertStringStartsWith('application/atom+xml', (string) $response->headers->get('Content-Type'));
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('Halyard status', (string) $xml->title);
        $titles = array_map(fn ($e) => (string) $e->title, iterator_to_array($xml->entry, false));
        $this->assertContains('Login errors', $titles);
        $this->assertContains('Maintenance: Database upgrade', $titles);
        $this->assertStringContainsString($incident->url(), (string) $response->getContent());
        $this->assertStringContainsString('Line &lt;two&gt;', (string) $response->getContent());
    }

    public function test_the_rss_feed_is_valid_xml(): void
    {
        StatusPage::openIncident('Login errors', 'Looking & checking.');

        $response = $this->get('/status/feed.rss')->assertOk();

        $this->assertStringStartsWith('application/rss+xml', (string) $response->headers->get('Content-Type'));
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('Login errors', (string) $xml->channel->item[0]->title);
    }

    public function test_an_empty_feed_is_still_valid(): void
    {
        $this->assertNotFalse(simplexml_load_string((string) $this->get('/status/feed.atom')->getContent()));
        $this->assertNotFalse(simplexml_load_string((string) $this->get('/status/feed.rss')->getContent()));
    }

    private function refreshRoutes(): void
    {
        $router = $this->app['router'];
        $router->setRoutes(new RouteCollection);
        require __DIR__.'/../../routes/web.php';
        $router->getRoutes()->refreshNameLookups();
    }
}
