<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Exceptions;

/**
 * A component status, incident impact or incident state that doesn't exist,
 * or can't be used where it was given.
 */
class InvalidStatus extends StatusPageException
{
    public static function for(string $value, string $kind = 'status'): self
    {
        return new self("\"{$value}\" is not a valid {$kind}.");
    }
}
