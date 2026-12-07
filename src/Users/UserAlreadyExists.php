<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

final readonly class UserAlreadyExists implements DomainError
{
    #[NoThrow]
    public function __construct(public string $email)
    {
    }
}
