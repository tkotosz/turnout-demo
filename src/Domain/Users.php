<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use RuntimeException;

/** Where users are kept. It can be down, as a database can: that throws. */
interface Users
{
    /**
     * Keeps a new user; one whose email address is taken is not.
     *
     * @throws RuntimeException the store is down
     */
    public function add(User $user): User|UserAlreadyExists;

    /**
     * Every user kept, by name.
     *
     * @return list<User>
     * @throws RuntimeException the store is down
     */
    public function all(): array;

    /**
     * The users from an offset, at most so many, by name.
     *
     * @param int<0, max> $offset
     * @param int<1, max> $limit
     * @return list<User>
     * @throws RuntimeException the store is down
     */
    public function page(int $offset, int $limit): array;

    /**
     * How many users are kept.
     *
     * @return int<0, max>
     * @throws RuntimeException the store is down
     */
    public function count(): int;

    /** @throws RuntimeException the store is down */
    public function find(string $name): User|UserNotFound;

    /** @throws RuntimeException the store is down */
    public function remove(string $name): void;
}
