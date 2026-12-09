<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Turnout\Console\Command;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Pipeline\Pipeline;

/** `users:list`: every user, one a line. */
#[Command('users:list', 'List the users')]
final readonly class ListUsersCommand
{
    /** @return Pipeline<NoInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NoInput::class, 'List users command')
            ->pipe(ToPageOfUsers::class)
            ->pipe(ListUsers::class)
            ->pipe(PrintUsers::class)
            ->pipeError(SomethingBroke::class);
    }
}
