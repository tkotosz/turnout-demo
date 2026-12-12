<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;

/** The listing's read model, from the users kept in memory: down when they are. */
final readonly class InMemoryListedUsers implements ListedUsers
{
    public function __construct(private InMemoryUsers $users)
    {
    }

    public function page(int $offset, int $limit): array
    {
        $listed = [];
        foreach (array_slice($this->users->all(), $offset, $limit) as $user) {
            $listed[] = new ListedUser($user->name->asString(), $user->email->asString());
        }

        return $listed;
    }

    public function count(): int
    {
        return count($this->users->all());
    }
}
