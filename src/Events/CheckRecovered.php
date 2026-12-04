<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Component;

/**
 * A component's HTTP check passed again after failing.
 */
class CheckRecovered
{
    use Dispatchable;

    public function __construct(public readonly Component $component) {}
}
