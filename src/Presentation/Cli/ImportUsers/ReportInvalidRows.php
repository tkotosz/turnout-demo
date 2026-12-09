<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Pipeline\Invalid;

/** Every invalid row at once, each by its number (counted from 1) and field: a usage error (exit code 2). */
final readonly class ReportInvalidRows
{
    /** @param Invalid<InvalidField> $invalid every row's problem by its position */
    #[NoThrow]
    public function __invoke(Invalid $invalid): Outcome
    {
        $problems = [];
        foreach ($invalid->errors as $position => $error) {
            $problems['row ' . ($position + 1) . " $error->field"] = $error->problem;
        }

        return Outcome::invalid($problems);
    }
}
