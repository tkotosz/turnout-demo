<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Component;

use Turnout\Demo\Application\ListUsers\Data\AllUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** Every user kept. The store can be down: that throws. */
final readonly class FindAll
{
    public function __construct(private Users $users)
    {
    }

    /** @return list<User> */
    public function __invoke(AllUsers $query): array
    {
        return $this->users->all();
    }
}
