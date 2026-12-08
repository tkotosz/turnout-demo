<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Turnout\Demo\Users\User;
use Turnout\Demo\Users\UserNotFound;
use Turnout\Demo\Users\Users;

/** One of the two users `GET /compare/{first}/{second}` names. */
final readonly class FindCompared
{
    /** @param 'first'|'second' $which */
    public function __construct(private Users $users, private string $which)
    {
    }

    public function __invoke(Compared $compared): User|UserNotFound
    {
        return $this->users->find($this->which === 'first' ? $compared->first : $compared->second);
    }

    public function __toString(): string
    {
        return "Find the $this->which user";
    }
}
