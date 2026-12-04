<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Exceptions;

/**
 * Posting an update to, or resolving, an incident that's already resolved.
 */
class IncidentAlreadyResolved extends StatusPageException
{
    public static function make(): self
    {
        return new self('This incident is already resolved.');
    }
}
