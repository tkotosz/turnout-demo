<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser;

use Turnout\Demo\Application\GetUser\Component\FindUser;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A user, by name; not found is an error the caller answers. */
final readonly class GetUser
{
    /** @return Pipeline<UserByName, User, UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UserByName::class, 'Get a user')
            ->pipe(FindUser::class);
    }
}
