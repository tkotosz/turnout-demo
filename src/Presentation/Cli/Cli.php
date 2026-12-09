<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli;

use Turnout\Console\Commands;
use Turnout\Demo\Presentation\Cli\Database\MigrateCommand;
use Turnout\Demo\Presentation\Cli\Database\SeedCommand;
use Turnout\Demo\Presentation\Cli\DeleteMatchingUsers\DeleteMatchingUsersCommand;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersCommand;
use Turnout\Demo\Presentation\Cli\ListUsers\ListUsersCommand;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpCommand;

/**
 * The console commands, run by `vendor/bin/turnout`: the same use cases the endpoints run, read
 * from the command line instead of a request. The one typing them runs the application: no one
 * signs in.
 */
final readonly class Cli implements Commands
{
    public function commands(): array
    {
        return [
            SignUpCommand::class,
            ListUsersCommand::class,
            ImportUsersCommand::class,
            DeleteMatchingUsersCommand::class,
            MigrateCommand::class,
            SeedCommand::class,
        ];
    }
}
