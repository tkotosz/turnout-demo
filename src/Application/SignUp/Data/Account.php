<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** A user to keep, with the password they chose. */
final readonly class Account
{
    #[NoThrow]
    public function __construct(public User $user, public string $password)
    {
    }
}
