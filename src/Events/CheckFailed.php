<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Component;

/**
 * A component's HTTP check failed. `failures` counts the failures in a row.
 */
class CheckFailed
{
    use Dispatchable;

    public function __construct(public readonly Component $component, public readonly string $error, public readonly int $failures) {}
}
