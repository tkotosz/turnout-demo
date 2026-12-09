<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\GetUser\Component;

use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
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
