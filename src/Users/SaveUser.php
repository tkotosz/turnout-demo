<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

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
