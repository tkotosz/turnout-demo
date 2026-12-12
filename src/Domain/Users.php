<?php

declare(strict_types=1);

namespace Turnout\Demo\Domain;

use RuntimeException;

/**
 * Where users are kept, for the use cases that change them; those that only read have read models
 * of their own. It can be down, as a database can: that throws.
 */
interface Users
{
    /**
     * An id no user has yet, for a new one.
     *
     * @throws RuntimeException no random data to make it from
     */
    public function nextId(): UserId;

    /**
     * Keeps a new user; one whose email address is taken is not. A user of a name already kept
     * replaces it, keeping its id: the user kept is given back, with that id.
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
     * The user of this name: how a request names one.
     *
     * @throws RuntimeException the store is down
     */
    public function find(string $name): User|UserNotFound;

    /**
     * The user of this id; none when it was removed.
     *
     * @throws RuntimeException the store is down
     */
    public function get(UserId $id): ?User;

    /** @throws RuntimeException the store is down */
    public function remove(UserId $id): void;
}
