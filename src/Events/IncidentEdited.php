<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\StatusPage\Models\Incident;

/**
 * An incident's title, impact or start time was corrected, without a timeline update.
 */
class IncidentEdited
{
    use Dispatchable;

    public function __construct(public readonly Incident $incident) {}
}
