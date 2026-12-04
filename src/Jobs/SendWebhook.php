<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;

/**
 * POSTs one event to one of your webhook URLs. Queued, retried three
 * times, and never allowed to break the request that caused it.
 */
class SendWebhook implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $url,
        public readonly array $payload,
    ) {}

    public function handle(): void
    {
        Http::timeout(10)
            ->withUserAgent((string) config('status-page.checks.user_agent', 'StatusPageCheck/1.0'))
            ->asJson()
            ->post($this->url, $this->payload)
            ->throw();
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }
}
