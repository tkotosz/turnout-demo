<?php

declare(strict_types=1);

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
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Trace\Traces;

// The test container: what differs from config/services.php, laid over it. tests/TestContainer.php
// boots the application with these (the application tests and the port tests run on it), and so
// can `vendor/bin/turnout shell --services tests/services.php`.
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

    // no runs kept
    Traces::class => null,
];
