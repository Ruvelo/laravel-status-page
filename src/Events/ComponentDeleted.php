<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Component;

/**
 * A component was deleted.
 */
class ComponentDeleted
{
    use Dispatchable;

    public function __construct(public readonly Component $component) {}
}
