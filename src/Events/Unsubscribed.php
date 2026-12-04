<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Subscriber;

/**
 * Someone unsubscribed. The subscriber row is already deleted.
 */
class Unsubscribed
{
    use Dispatchable;

    public function __construct(public readonly Subscriber $subscriber) {}
}
