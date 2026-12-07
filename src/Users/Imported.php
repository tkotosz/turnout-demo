<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

/** The answer to an import. */
final class Imported
{
    /** @param list<User> $users */
    #[NoThrow]
    public function __invoke(array $users): Response
    {
        return new Response(201, 'imported ' . count($users) . ' users');
    }
}
