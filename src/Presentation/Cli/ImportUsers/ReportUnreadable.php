<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

/** A file an import cannot read: a usage error (exit code 2), saying why. */
final readonly class ReportUnreadable
{
    #[NoThrow]
    public function __invoke(UnreadableFile $unreadable): Outcome
    {
        return new Outcome(Outcome::INVALID)->with(Tone::Error, ...$unreadable->problems);
    }
}
