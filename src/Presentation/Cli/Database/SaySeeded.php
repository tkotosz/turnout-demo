<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** `[OK] Sample users added: ada, alan.` */
final readonly class SaySeeded
{
    /** @param list<string> $users */
    #[NoThrow]
    public function __invoke(array $users): Outcome
    {
        return Outcome::success('Sample users added: ' . implode(', ', $users) . '.');
    }
}
