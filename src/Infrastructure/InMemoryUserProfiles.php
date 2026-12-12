<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;

/** The profiles' read model, from the users kept in memory: down when they are. */
final readonly class InMemoryUserProfiles implements UserProfiles
{
    public function __construct(private InMemoryUsers $users)
    {
    }

    public function find(string $name): UserProfile|UserNotFound
    {
        $user = $this->users->find($name);

        return $user instanceof User ? new UserProfile($user->name->asString(), $user->email->asString()) : $user;
    }
}
