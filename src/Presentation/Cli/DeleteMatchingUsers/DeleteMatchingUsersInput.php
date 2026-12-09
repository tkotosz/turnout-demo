<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Symfony\Component\Console\Attribute\Argument;
use Tkotosz\NoThrow\NoThrow;

/** `users:delete-matching <prefix>`: the start of the names to delete. */
final readonly class DeleteMatchingUsersInput
{
    /** @param non-empty-string $prefix */
    #[NoThrow]
    public function __construct(
        #[Argument('The start of the names of the users to delete')] public string $prefix,
    ) {
    }
}
