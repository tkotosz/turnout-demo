<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers;

use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Component\FindAll;
use Turnout\Demo\Application\ListUsers\Data\AllUsers;
use Turnout\Demo\Domain\User;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Every user, the listing audited on the way (`tee`). */
final readonly class ListUsers
{
    /** @return Pipeline<AllUsers, list<User>, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(AllUsers::class, 'List users')
            ->pipe(FindAll::class)
            ->tee(Audit::class);
    }
}
