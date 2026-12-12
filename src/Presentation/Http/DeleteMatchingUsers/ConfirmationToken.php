<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

/**
 * The token a 428 gives for the users it shows, and the client sends back to confirm them: the same
 * users give the same token, in any order; any other set, another one (SHA-256 of their sorted ids
 * as a JSON list). Users deleted and made again under the same names are other users: another
 * token. It stays short whatever the number of users.
 */
final readonly class ConfirmationToken
{
    /** @param list<string> $ids */
    public static function of(array $ids): string
    {
        sort($ids);

        return hash('sha256', json_encode($ids, JSON_THROW_ON_ERROR));
    }
}
