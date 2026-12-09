<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Database;

use Turnout\Console\NoInput;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;

/** Makes the database's tables: the migrations not run yet, run. */
final readonly class RunMigrations
{
    public function __construct(private Migrations $migrations)
    {
    }

    /** @return list<string> the migrations run */
    public function __invoke(NoInput $input): array
    {
        return $this->migrations->run();
    }
}
