<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Domain\User;

/** How many users were made, and who. */
final readonly class SayImported
{
    /** @param list<User> $users */
    #[NoThrow]
    public function __invoke(array $users): Outcome
    {
        $names = [];
        foreach ($users as $user) {
            $names[] = $user->name->asString();
        }

        return Outcome::success(sprintf(
            'Imported %d user%s%s',
            count($users),
            count($users) === 1 ? '' : 's',
            $users === [] ? '.' : ': ' . implode(', ', $names) . '.',
        ));
    }
}
