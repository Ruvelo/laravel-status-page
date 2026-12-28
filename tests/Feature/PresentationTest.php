<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class PresentationTest extends TestCase
{
    public function test_the_badge_shows_the_overall_status(): void
    {
        $html = Blade::render('<x-status-page::badge class="ms-auto" />');

        $this->assertStringContainsString('All systems operational', $html);
        $this->assertStringContainsString('href="http://localhost/status"', $html);
        $this->assertStringContainsString('status-badge--success', $html);
        $this->assertStringContainsString('ms-auto', $html);
        $this->assertStringContainsString('data-status="operational"', $html);

        StatusPage::openIncident('Down', 'Down.', 'major_outage');

        $html = Blade::render('<x-status-page::badge :link="false" label="Status" />');
        $this->assertStringContainsString('status-badge--danger', $html);
        $this->assertStringContainsString('>Status</span>', $html);
        $this->assertStringNotContainsString('href=', $html);
    }

    public function test_the_badge_brings_its_styles_once(): void
    {
        $html = Blade::render('<x-status-page::badge /><x-status-page::badge />');

        $this->assertSame(1, substr_count($html, '<style'));
    }

    public function test_inline_styles_carry_the_csp_nonce_when_there_is_one(): void
    {
        $this->assertStringNotContainsString('nonce=', (string) $this->get('/status')->getContent());

        Vite::useCspNonce('abc123');

        $html = (string) $this->get('/status')->getContent();
        $this->assertSame(substr_count($html, '<style'), substr_count($html, 'nonce="abc123"'));
        $this->assertGreaterThan(0, substr_count($html, '<style'));
        $this->assertStringContainsString('nonce="abc123"', Blade::render('<x-status-page::badge />'));
    }

    public function test_the_page_has_light_and_dark_mode_and_no_scripts(): void
    {
        $html = (string) $this->get('/status')->getContent();

        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
        $this->assertStringContainsString('[data-theme="dark"]', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('rel="alternate" type="application/atom+xml"', $html);
    }

    public function test_the_1x_layout_and_section_settings_still_work(): void
    {
        View::addLocation(__DIR__.'/../Fixtures/views');
        config(['status-page.layout' => 'host', 'status-page.section' => 'main']);
        Component::factory()->create(['name' => 'API']);

        $this->get('/status')
            ->assertOk()
            ->assertSeeInOrder(['HOST HEADER', 'All systems operational', 'API', 'HOST FOOTER'])
            ->assertSee('<div class="ruvelo-status-page ruvelo-status-page--embedded">', false);
    }

    public function test_it_speaks_french_spanish_and_german(): void
    {
        Component::factory()->create(['name' => 'API']);

        foreach (['fr' => 'Tous les systèmes sont opérationnels', 'es' => 'Todos los sistemas operativos', 'de' => 'Alle Systeme betriebsbereit'] as $locale => $headline) {
            app()->setLocale($locale);

            $this->get('/status')->assertOk()->assertSee($headline)->assertSee('<html lang="'.$locale.'">', false);
        }
    }

    public function test_every_language_has_every_string(): void
    {
        $flatten = function (array $lines, string $prefix = '') use (&$flatten): array {
            $keys = [];
            foreach ($lines as $key => $value) {
                $keys = [...$keys, ...(is_array($value) ? $flatten($value, $prefix.$key.'.') : [$prefix.$key])];
            }

            return $keys;
        };

        $english = $flatten(require __DIR__.'/../../lang/en/status.php');

        foreach (['fr', 'es', 'de'] as $locale) {
            $this->assertSame($english, $flatten(require __DIR__."/../../lang/{$locale}/status.php"), "lang/{$locale} doesn't match lang/en.");
        }
    }

    public function test_the_routes_sit_under_status(): void
    {
        $this->assertSame('http://localhost/status', route('status-page.index'));
        $this->assertSame('http://localhost/status.json', route('status-page.json'));
        $this->assertSame('http://localhost/status/feed.atom', route('status-page.feed.atom'));
    }
}
