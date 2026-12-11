<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

/**
 * The token a 428 gives for the users it shows, and the client sends back to confirm them: the same
 * names give the same token, in any order; any other set, another one (SHA-256 of the sorted names
 * as a JSON list). It stays short whatever the number of users.
 */
final readonly class ConfirmationToken
{
    /** @param list<string> $names */
    public static function of(array $names): string
    {
        sort($names);

        return hash('sha256', json_encode($names, JSON_THROW_ON_ERROR));
    }
}
