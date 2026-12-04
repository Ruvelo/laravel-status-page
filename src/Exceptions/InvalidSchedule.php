<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Exceptions;

/**
 * A maintenance window that ends before it starts.
 */
class InvalidSchedule extends StatusPageException
{
    public static function endsBeforeStart(): self
    {
        return new self('A maintenance window must end after it starts.');
    }
}
