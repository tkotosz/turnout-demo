<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\DomainError;

final readonly class UserNotFound implements DomainError
{
    public function __construct(public string $name)
    {
    }
}
