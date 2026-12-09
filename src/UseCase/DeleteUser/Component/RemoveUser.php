<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\DeleteUser\Component;

use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Http\Auth\Authenticated;

/** Removes the user; the user removed. The store can be down: that throws. */
final readonly class RemoveUser
{
    public function __construct(private Users $users)
    {
    }

    /** @param Authenticated<User, array{name: string}> $request */
    public function __invoke(Authenticated $request): User
    {
        $this->users->remove($request->user->name);

        return $request->user;
    }
}
