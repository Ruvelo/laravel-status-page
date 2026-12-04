<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Incident;

/**
 * An incident was deleted, with its timeline.
 */
class IncidentDeleted
{
    use Dispatchable;

    public function __construct(public readonly Incident $incident) {}
}
