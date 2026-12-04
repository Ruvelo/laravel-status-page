<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Enums;

/**
 * Where an incident is: the label on each update in its timeline.
 */
enum IncidentState: string
{
    case Investigating = 'investigating';
    case Identified = 'identified';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';

    public function label(): string
    {
        return __('status-page::status.state.'.$this->value);
    }
}
