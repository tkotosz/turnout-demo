<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignIn\Error;

use Turnout\Pipeline\DomainError;

/** The name or the password is wrong: which one is not said. */
final readonly class WrongCredentials implements DomainError
{
}
