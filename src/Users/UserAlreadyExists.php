<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\DomainError;
use Turnout\NoThrow;

final readonly class UserAlreadyExists implements DomainError
{
    #[NoThrow]
    public function __construct(public string $email)
    {
    }
}
