<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;

/** What was typed made the use case's command. */
final readonly class ToDeleteMatching
{
    #[NoThrow]
    public function __invoke(DeleteMatchingUsersInput $input): DeleteMatching
    {
        return new DeleteMatching($input->prefix);
    }
}
