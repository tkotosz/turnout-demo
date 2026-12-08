<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Turnout\Demo\Users\User;
use Turnout\Demo\Users\UserNotFound;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Matched;

/** The user `GET /users/{name}` names. */
final readonly class FindUser
{
    public function __construct(private Users $users)
    {
    }

    /** @param Matched<array{name: non-empty-string}> $matched */
    public function __invoke(Matched $matched): User|UserNotFound
    {
        return $this->users->find($matched->params['name']);
    }
}
