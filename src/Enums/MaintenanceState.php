<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Enums;

/**
 * Where a maintenance window is. Worked out from its times, so it moves
 * from scheduled to in progress to completed on its own.
 */
enum MaintenanceState: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('status-page::status.maintenance_state.'.$this->value);
    }
}
