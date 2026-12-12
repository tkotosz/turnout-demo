<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\ReadModel;

use RuntimeException;

/** The users as a listing shows them: a page at a time, by name. The store can be down: that throws. */
interface ListedUsers
{
    /**
     * The users from an offset, at most so many, by name.
     *
     * @param int<0, max> $offset
     * @param int<1, max> $limit
     * @return list<ListedUser>
     * @throws RuntimeException the store is down
     */
    public function page(int $offset, int $limit): array;

    /**
     * How many users there are.
     *
     * @return int<0, max>
     * @throws RuntimeException the store is down
     */
    public function count(): int;
}
