<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/**
 * What is not right in a field of a sign-up, to tell the person. Which field it is comes from
 * validateAll: the name of the part that gave it.
 */
final readonly class Problem implements DomainError
{
    #[NoThrow]
    public function __construct(public string $what)
    {
    }
}
