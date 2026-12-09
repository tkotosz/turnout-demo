<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Pipeline\Invalid;

/** Every problem of a sign-up at once, by field: a usage error (exit code 2). */
final readonly class ReportProblems
{
    /** @param Invalid<Problem> $invalid every problem by the field's name */
    #[NoThrow]
    public function __invoke(Invalid $invalid): Outcome
    {
        return Outcome::invalid(array_map(static fn (Problem $problem): string => $problem->what, $invalid->errors));
    }
}
