<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\IncidentUpdate;

/**
 * An incident was resolved. Fired after IncidentUpdated for the closing update.
 */
class IncidentResolved
{
    use Dispatchable;

    public function __construct(public readonly Incident $incident, public readonly IncidentUpdate $update) {}
}
