<?php

declare(strict_types=1);

namespace Turnout\Demo\Import;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/** A field of a row that is not right, and what to tell the person. */
final readonly class InvalidField implements DomainError
{
    #[NoThrow]
    public function __construct(public string $field, public string $problem)
    {
    }
}
