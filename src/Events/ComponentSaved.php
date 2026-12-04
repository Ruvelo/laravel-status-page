<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Component;

/**
 * A component was created or changed.
 */
class ComponentSaved
{
    use Dispatchable;

    public function __construct(public readonly Component $component, public readonly bool $created) {}
}
