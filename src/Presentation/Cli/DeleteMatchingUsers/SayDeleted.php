<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;

/** The users deleted, said. */
final readonly class SayDeleted
{
    #[NoThrow]
    public function __invoke(DeletedUsers $deleted): Outcome
    {
        return Outcome::success(sprintf(
            'Deleted %d %s: %s',
            count($deleted->names),
            count($deleted->names) === 1 ? 'user' : 'users',
            implode(', ', $deleted->names),
        ));
    }
}
