<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteUser;

use Turnout\Demo\Application\DeleteUser\Component\OwnAccount;
use Turnout\Demo\Application\DeleteUser\Component\RemoveUser;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Domain\User;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A user deletes an account: their own only (authorization), then it is removed. */
final readonly class DeleteUser
{
    /** @return Pipeline<DeleteAccount, User, NotYourAccount|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(DeleteAccount::class, 'Delete a user')
            ->pipe(OwnAccount::class)
            ->pipe(RemoveUser::class);
    }
}
