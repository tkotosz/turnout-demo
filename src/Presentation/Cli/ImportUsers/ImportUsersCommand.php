<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Presentation\Cli\Answer\AnswerEmailTaken;
use Turnout\Pipeline\Pipeline;

/**
 * `users:import <file>`: the rows read from a JSON file, the use case run, the users made said;
 * the invalid rows, or a file it cannot read (exit code 2), an email address taken (exit code 1).
 */
#[Command('users:import', 'Import users from a JSON file')]
final readonly class ImportUsersCommand
{
    /** @return Pipeline<ImportUsersInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ImportUsersInput::class, 'Import users command')
            ->pipe(ReadFile::class)
            ->pipe(ImportUsers::class)
            ->pipe(SayImported::class)
            ->pipeError(ReportUnreadable::class)
            ->pipeError(ReportInvalidRows::class)
            ->pipeError(AnswerEmailTaken::class)
            ->pipeError(SomethingBroke::class);
    }
}
