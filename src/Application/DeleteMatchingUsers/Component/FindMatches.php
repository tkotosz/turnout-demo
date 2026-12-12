<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Component;

use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\Matches;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** The users whose name starts with the prefix; none, NoMatches. The store can be down: that throws. */
final readonly class FindMatches
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(DeleteMatching $command): Matches|NoMatches
    {
        $found = array_values(array_filter(
            $this->users->all(),
            static fn (User $user): bool => str_starts_with($user->name->asString(), $command->prefix),
        ));

        return $found === [] ? new NoMatches($command->prefix) : new Matches($found);
    }
}
