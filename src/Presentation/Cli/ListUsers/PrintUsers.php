<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Domain\User;

/** The users, one a line: `ada <ada@example.com>`. */
final readonly class PrintUsers
{
    /** @param list<User> $users */
    #[NoThrow]
    public function __invoke(array $users): Outcome
    {
        return Outcome::text(...array_map(static fn (User $user): string => "$user->name <$user->email>", $users));
    }
}
