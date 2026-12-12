<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser;

use Turnout\Demo\Application\GetUser\Component\FindUser;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A user's profile, by name; not found is an error the caller answers. */
final readonly class GetUser
{
    /** @return Pipeline<UserByName, UserProfile, UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UserByName::class, 'Get a user')
            ->pipe(FindUser::class);
    }
}
