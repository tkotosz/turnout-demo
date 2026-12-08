<?php

declare(strict_types=1);

namespace Turnout\Demo;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/** A request whose body cannot be read: not a form or a JSON object, or a field of the wrong kind. */
final readonly class Unreadable implements DomainError
{
    #[NoThrow]
    public function __construct(public string $reason)
    {
    }
}
