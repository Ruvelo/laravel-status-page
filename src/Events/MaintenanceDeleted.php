<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Maintenance;

/**
 * A maintenance window was deleted.
 */
class MaintenanceDeleted
{
    use Dispatchable;

    public function __construct(public readonly Maintenance $maintenance) {}
}
