<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Maintenance;

/**
 * A maintenance window was changed, completed early or cancelled.
 */
class MaintenanceUpdated
{
    use Dispatchable;

    public function __construct(public readonly Maintenance $maintenance) {}
}
