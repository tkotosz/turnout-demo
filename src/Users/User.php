<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Tkotosz\NoThrow\NoThrow;

final readonly class User
{
    #[NoThrow]
    public function __construct(public string $name, public string $email)
    {
    }
}
