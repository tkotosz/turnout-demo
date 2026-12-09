<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Input\Fields;

/**
 * The names a request confirms the deletion of: its body's `confirm` list, the names a 428 answer
 * showed, sent back. Null when it confirms nothing (no such field, a body it cannot read).
 */
final readonly class Confirmation
{
    /** @return list<string>|null */
    public static function in(ServerRequestInterface $request): ?array
    {
        $fields = Fields::of($request);
        $confirm = is_array($fields) ? ($fields[0]['confirm'] ?? null) : null;
        if (!is_array($confirm) || !array_is_list($confirm)) {
            return null;
        }

        return array_values(array_filter($confirm, is_string(...))) === $confirm ? $confirm : null;
    }
}
