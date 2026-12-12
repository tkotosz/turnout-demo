<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteUser\Component;

use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** Removes the user; the user removed. The store can be down: that throws. */
final readonly class RemoveUser
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(DeleteAccount $request): User
    {
        $this->users->remove($request->by->name->asString());

        return $request->by;
    }
}
