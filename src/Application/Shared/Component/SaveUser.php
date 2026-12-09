<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\Shared\Component;

use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\Users;

/** Keeps a new user: a sign-up's, or each of an import's. The store can be down: that throws. */
final readonly class SaveUser
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(User $user): User|UserAlreadyExists
    {
        return $this->users->add($user);
    }
}
