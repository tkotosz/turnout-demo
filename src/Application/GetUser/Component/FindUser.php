<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser\Component;

use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;

/** The user of that name, or not found. The store can be down: that throws. */
final readonly class FindUser
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(UserByName $wanted): User|UserNotFound
    {
        return $this->users->find($wanted->name);
    }
}
