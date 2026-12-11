<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** `[OK] Migrated: 001-users, 002-passwords.`, or that there was nothing to do. */
final readonly class SayMigrated
{
    /** @param list<string> $ran */
    #[NoThrow]
    public function __invoke(array $ran): Outcome
    {
        return $ran === []
            ? Outcome::success('Nothing to migrate: the database is up to date.')
            : Outcome::success('Migrated: ' . implode(', ', $ran) . '.');
    }
}
