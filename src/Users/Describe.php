<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

/** One line about a user. */
final class Describe
{
    #[NoThrow]
    public function __invoke(User $user): string
    {
        return "$user->name <$user->email>";
    }
}
