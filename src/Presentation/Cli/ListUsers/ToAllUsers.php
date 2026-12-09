<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\NoInput;
use Turnout\Demo\Application\ListUsers\Data\AllUsers;

/** The command, typed with nothing more, read into the use case's command. */
final readonly class ToAllUsers
{
    #[NoThrow]
    public function __invoke(NoInput $input): AllUsers
    {
        return new AllUsers();
    }
}
