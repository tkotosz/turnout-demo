<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

final readonly class User
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
