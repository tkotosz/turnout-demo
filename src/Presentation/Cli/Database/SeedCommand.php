<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Turnout\Console\Command;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/** `db:seed`: the sample users added (ada and alan), to try the demo with. */
#[Command('db:seed', 'Add the sample users: ada and alan')]
final readonly class SeedCommand
{
    /** @return Pipeline<NoInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NoInput::class, 'Seed command')
            ->pipe(AddSampleUsers::class)
            ->pipe(SaySeeded::class)
            ->pipeError(SomethingBroke::class);
    }
}
