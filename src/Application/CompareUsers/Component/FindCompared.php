<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Component;

use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUser;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Domain\UserNotFound;

/** One of the two users a pair names. The store can be down: that throws. */
final readonly class FindCompared
{
    /** @param 'first'|'second' $which */
    public function __construct(private ComparedUsers $users, private string $which)
    {
    }

    public function __invoke(Pair $pair): ComparedUser|UserNotFound
    {
        return $this->users->find($this->which === 'first' ? $pair->first : $pair->second);
    }

    public function __toString(): string
    {
        return "Find the $this->which user";
    }
}
