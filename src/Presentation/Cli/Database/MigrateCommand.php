<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Turnout\Console\Command;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/** `db:migrate`: the database's tables made (DATABASE_PATH, var/demo.sqlite by default). */
#[Command('db:migrate', 'Make the database\'s tables: the migrations not run yet')]
final readonly class MigrateCommand
{
    /** @return Pipeline<NoInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NoInput::class, 'Migrate command')
            ->pipe(RunMigrations::class)
            ->pipe(SayMigrated::class)
            ->pipeError(SomethingBroke::class);
    }
}
