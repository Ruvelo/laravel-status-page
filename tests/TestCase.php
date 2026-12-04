<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\StatusPage\StatusPageServiceProvider;
use Ruvelo\StatusPage\Tests\Fixtures\User;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [StatusPageServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));
        $app['config']->set('app.url', 'https://app.test');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('status-page.name', 'Halyard');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('status-page-manage', fn (User $user) => $user->is_admin);
    }

    protected function user(string $name = 'Ada Lovelace', bool $admin = false): User
    {
        $first = strtolower(explode(' ', $name)[0]);

        return User::forceCreate([
            'name' => $name,
            'email' => $first.'@example.com',
            'password' => 'secret',
            'is_admin' => $admin,
        ]);
    }

    protected function admin(): User
    {
        return $this->user('Grace Hopper', admin: true);
    }
}
