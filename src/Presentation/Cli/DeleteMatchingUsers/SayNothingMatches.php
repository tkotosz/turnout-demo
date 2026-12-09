<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;

/** No user matches: nothing to do, said as a warning (exit code 0). */
final readonly class SayNothingMatches
{
    #[NoThrow]
    public function __invoke(NoMatches $e): Outcome
    {
        return Outcome::text()->with(Tone::Warning, "No user's name starts with \"$e->prefix\": nothing deleted.");
    }
}
