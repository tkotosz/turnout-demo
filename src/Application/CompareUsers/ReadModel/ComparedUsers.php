<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\ReadModel;

use RuntimeException;
use Turnout\Demo\Domain\UserNotFound;

/** The users as a comparison needs them, by name. The store can be down: that throws. */
interface ComparedUsers
{
    /** @throws RuntimeException the store is down */
    public function find(string $name): ComparedUser|UserNotFound;
}
