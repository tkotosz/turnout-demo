<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Matched;

/** Every user, for `GET /users`. */
final readonly class ListUsers
{
    public function __construct(private Users $users)
    {
    }

    /**
     * @param Matched<array{}> $matched
     * @return list<User>
     */
    public function __invoke(Matched $matched): array
    {
        return $this->users->all();
    }
}
