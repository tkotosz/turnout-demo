<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

/** Where users are kept. It can be down, as a database can: that throws. */
interface Users
{
    /**
     * Keeps a new user; one whose email address is taken is not.
     *
     * @throws \RuntimeException the store is down
     */
    public function add(User $user): User|UserAlreadyExists;

    /**
     * @return list<User>
     * @throws \RuntimeException the store is down
     */
    public function all(): array;

    /** @throws \RuntimeException the store is down */
    public function find(string $name): User|UserNotFound;

    /** @throws \RuntimeException the store is down */
    public function remove(string $name): void;
}
