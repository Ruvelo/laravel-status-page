<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Ruvelo\StatusPage\Tests\TestCase;

class CustomPathTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('status-page.path', 'system-status');
    }

    public function test_everything_moves_with_the_path(): void
    {
        $this->get('/system-status')->assertOk()->assertSee('All systems operational');
        $this->get('/system-status.json')->assertOk()->assertJsonPath('status.indicator', 'operational');
        $this->get('/system-status/feed.rss')->assertOk();
        $this->get('/status')->assertNotFound();
    }
}
