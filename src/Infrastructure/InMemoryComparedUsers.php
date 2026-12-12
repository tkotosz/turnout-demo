<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUser;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;

/** The comparison's read model, from the users kept in memory: down when they are. */
final readonly class InMemoryComparedUsers implements ComparedUsers
{
    public function __construct(private InMemoryUsers $users)
    {
    }

    public function find(string $name): ComparedUser|UserNotFound
    {
        $user = $this->users->find($name);

        return $user instanceof User ? new ComparedUser($user->name->asString(), $user->email->domain()) : $user;
    }
}
