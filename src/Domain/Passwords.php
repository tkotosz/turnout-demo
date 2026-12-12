<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use RuntimeException;

/** Where users' passwords are kept, as hashes: set at sign-up, checked at sign-in. */
interface Passwords
{
    /** @throws RuntimeException the store is down */
    public function keep(UserId $user, string $password): void;

    /** @throws RuntimeException the store is down */
    public function matches(UserId $user, string $password): bool;
}
