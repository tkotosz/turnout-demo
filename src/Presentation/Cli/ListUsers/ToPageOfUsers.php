<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\NoInput;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;

/** The command, typed with nothing more, read into the use case's command: the first 100 users. */
final readonly class ToPageOfUsers
{
    #[NoThrow]
    public function __invoke(NoInput $input): PageOfUsers
    {
        return new PageOfUsers(1, 100);
    }
}
