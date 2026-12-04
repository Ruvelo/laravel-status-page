<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Subscriber;

/**
 * Someone confirmed their email address and now gets updates.
 */
class SubscriberConfirmed
{
    use Dispatchable;

    public function __construct(public readonly Subscriber $subscriber) {}
}
