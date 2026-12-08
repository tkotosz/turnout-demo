<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NoThrow;

final readonly class UserNotFound implements DomainError
{
    #[NoThrow]
    public function __construct(public string $name)
    {
    }
}
