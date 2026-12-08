<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

/** A user with this email address is kept already. */
final readonly class UserAlreadyExists implements DomainError
{
    #[NoThrow]
    public function __construct(public string $email)
    {
    }
}
