<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\GetUser\ReadModel;

use RuntimeException;
use Turnout\Demo\Domain\UserNotFound;

/** The users' profiles, by name. The store can be down: that throws. */
interface UserProfiles
{
    /** @throws RuntimeException the store is down */
    public function find(string $name): UserProfile|UserNotFound;
}
