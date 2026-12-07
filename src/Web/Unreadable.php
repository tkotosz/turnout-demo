<?php

declare(strict_types=1);

namespace Turnout\Demo\Web;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/** A request the application cannot read: a body that is not a form or JSON of text fields. */
final readonly class Unreadable implements DomainError
{
    #[NoThrow]
    public function __construct(public string $reason)
    {
    }
}
