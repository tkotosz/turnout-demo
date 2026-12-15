<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `users:delete-matching <prefix> [--yes]`: the start of the names to delete, and deleting without asking. */
final readonly class DeleteMatchingUsersInput
{
    /** @param non-empty-string $prefix */
    #[NoThrow]
    public function __construct(
        #[Argument('The start of the names of the users to delete')] public string $prefix,
        #[Option('Delete them without asking', shortcut: 'y')] public bool $yes = false,
    ) {
    }
}
