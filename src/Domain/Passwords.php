<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

/** Where users' passwords are kept, as hashes: set at sign-up, checked at sign-in. */
interface Passwords
{
    /** @throws \RuntimeException the store is down */
    public function keep(string $user, string $password): void;

    /** @throws \RuntimeException the store is down */
    public function matches(string $user, string $password): bool;
}
