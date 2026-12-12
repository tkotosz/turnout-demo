<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser\Component;

use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Domain\UserNotFound;

/** The profile of the user of that name, or not found. The store can be down: that throws. */
final readonly class FindUser
{
    public function __construct(private UserProfiles $profiles)
    {
    }

    public function __invoke(UserByName $wanted): UserProfile|UserNotFound
    {
        return $this->profiles->find($wanted->name);
    }
}
