<?php

declare(strict_types=1);

use Tkotosz\Container\Container;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryComparedUsers;
use Turnout\Demo\Infrastructure\InMemoryListedUsers;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUserProfiles;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\Application\CurrentExample;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Pipeline\Observer;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// The test container: what differs from config/services.php, laid over it. tests/TestContainer.php
// boots the application with these (the application tests and the port tests run on it), and so
// can `vendor/bin/turnout shell --services tests/services.php`.

// TURNOUT_EXAMPLES: unset, no runs kept; 1, the example runs kept in var/examples/; any other
// value, kept in that folder, relative to the project unless absolute
$examples = getenv('TURNOUT_EXAMPLES');
$folder = match ($examples) {
    false, '' => null,
    '1' => dirname(__DIR__) . '/var/examples',
    default => str_starts_with($examples, '/') ? $examples : dirname(__DIR__) . "/$examples",
};

return [
    // the users and passwords in memory, in place of the database; the read models read the same
    // users, as the database's read the same tables, so nothing reads the database
    Users::class => InMemoryUsers::class,
    ListedUsers::class => InMemoryListedUsers::class,
    UserProfiles::class => InMemoryUserProfiles::class,
    ComparedUsers::class => InMemoryComparedUsers::class,
    Passwords::class => InMemoryPasswords::class,

    // the sessions in memory, in place of the files
    Sessions::class => InMemorySessions::class,

    // no spans (config/services.php writes them in development)
    Observer::class => null,

    // no runs kept, unless TURNOUT_EXAMPLES asks for the example runs: every run of a use case
    // the scenarios run, with its values (test data; secrets masked), labeled with the scenario
    // running (`Sign up › A new user signs up`: ExampleContext writes it in CurrentExample). The
    // folder is emptied before the suite, so `most` only has to be more than one suite's runs
    Traces::class => $folder === null ? null : static fn (Container $c): Traces => new Traces(
        $folder,
        Keep::Every,
        values: true,
        most: 10_000,
        root: dirname(__DIR__),
        label: static fn (): ?string => $c->get(CurrentExample::class)->label,
    ),
];
