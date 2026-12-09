<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ListUsers\Data\AllUsers;
use Turnout\Http\Negotiation\Negotiated;

/** `GET /users` asks for every user: nothing to read from it. */
final readonly class ToAllUsers
{
    /** @param Negotiated<mixed> $request */
    #[NoThrow]
    public function __invoke(Negotiated $request): AllUsers
    {
        return new AllUsers();
    }
}
