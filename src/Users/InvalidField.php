<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/** A field of an imported row that is not right, and what to tell the person. */
final readonly class InvalidField implements DomainError
{
    #[NoThrow]
    public function __construct(public string $field, public string $problem)
    {
    }
}
