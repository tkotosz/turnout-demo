<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A value that is not right, and what it should be, to tell the person: "at least 2 characters". */
final readonly class InvalidValue implements DomainError
{
    #[NoThrow]
    public function __construct(public string $what)
    {
    }
}
