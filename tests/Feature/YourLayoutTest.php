<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Facades\Vite;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class YourLayoutTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['view']->addLocation(__DIR__.'/../Fixtures/views');
    }

    public function test_without_a_layout_the_page_stands_on_its_own(): void
    {
        Component::factory()->create(['name' => 'API']);

        $this->get('/status')->assertOk()
            ->assertSee('<body class="ruvelo-status-page">', false)
            ->assertSee('prefers-color-scheme: dark', false)
            ->assertSee('API')
            ->assertDontSee('ruvelo-status-page--embedded')
            ->assertDontSee('--ruvelo-accent');
    }

    public function test_inside_your_layout_between_your_header_and_footer(): void
    {
        config(['status-page.layout.view' => 'site']);
        Component::factory()->create(['name' => 'API']);

        $html = $this->get('/status')->assertOk()
            ->assertSeeInOrder(["The site's header", 'ruvelo-status-page--embedded', 'sp-banner', 'API', "The site's footer"], false)
            ->assertSee('var(--ruvelo-accent', false)
            ->getContent();

        // It leaves your page alone: no colour scheme, no OS dark mode.
        $this->assertStringNotContainsString('prefers-color-scheme', (string) $html);
        $this->assertStringNotContainsString('color-scheme:', (string) $html);
        $this->assertSame(1, substr_count((string) $html, 'class="sp-banner'));
    }

    public function test_the_manage_screens_sit_inside_your_layout_too(): void
    {
        config(['status-page.layout.view' => 'site']);

        $this->actingAs($this->admin())->get('/status/manage/incidents')->assertOk()
            ->assertSeeInOrder(["The site's header", 'ruvelo-status-page--embedded', 'sp-admin-tabs', "The site's footer"], false);
    }

    public function test_page_titles_and_styles_go_in_your_head_section_when_you_name_one(): void
    {
        config(['status-page.layout' => ['view' => 'site', 'section' => 'content', 'head_section' => 'head']]);

        $html = (string) $this->get('/status/history')->assertOk()
            ->assertSeeInOrder(['<head>', '<title>', '<meta name="description"', '<style', '</head>', "The site's header", 'ruvelo-status-page--embedded'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '--status-bg: var(--ruvelo-bg'));
    }

    public function test_the_shared_ruvelo_settings_apply_and_the_status_page_ones_win(): void
    {
        $config = fn () => (require __DIR__.'/../../config/status-page.php')['layout'];

        putenv('RUVELO_LAYOUT=site');
        putenv('RUVELO_SECTION=main');

        try {
            $this->assertSame(['view' => 'site', 'section' => 'main', 'head_section' => null], $config());

            putenv('STATUS_PAGE_LAYOUT=layouts.status');
            putenv('STATUS_PAGE_HEAD_SECTION=head');

            $this->assertSame(['view' => 'layouts.status', 'section' => 'main', 'head_section' => 'head'], $config());
        } finally {
            putenv('RUVELO_LAYOUT');
            putenv('RUVELO_SECTION');
            putenv('STATUS_PAGE_LAYOUT');
            putenv('STATUS_PAGE_HEAD_SECTION');
        }

        $this->assertNull($config()['view']);
        $this->assertSame('content', $config()['section']);
        $this->assertNull(StatusPage::hostLayout());
    }

    public function test_the_style_tags_carry_the_csp_nonce_inside_your_layout(): void
    {
        config(['status-page.layout.view' => 'site']);
        Vite::useCspNonce('n0nce');

        $html = (string) $this->get('/status')->assertOk()->getContent();

        $this->assertGreaterThan(0, substr_count($html, '<style'));
        $this->assertSame(substr_count($html, '<style'), substr_count($html, 'nonce="n0nce"'));
    }

    public function test_a_broken_layout_still_shows_the_status_page(): void
    {
        config(['status-page.layout.view' => 'broken']);
        Component::factory()->create(['name' => 'API']);

        $this->get('/status')->assertOk()
            ->assertSee('<body class="ruvelo-status-page">', false)
            ->assertSee('API');

        config(['status-page.layout.view' => 'broken']);
        $this->actingAs($this->admin())->get('/status/manage/components')->assertOk()
            ->assertSee('<body class="ruvelo-status-page">', false);
    }
}
