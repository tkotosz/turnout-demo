<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Tkotosz\Container\Container;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryComparedUsers;
use Turnout\Demo\Infrastructure\InMemoryListedUsers;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUserProfiles;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/**
 * The application's own container (config/services.php, as the kernel boots it), with the
 * in-memory adapters in place of the database and the session files, and no runs kept: what the
 * application tests (Behat calls `create()` for each scenario, behat.php) and the port tests run
 * on. Empty unless the services given add to it, or the users given are kept; the read models
 * read those same users, as the database's read the same tables, so nothing reads the database.
 */
final class TestContainer
{
    private function __construct()
    {
    }

    /** @param array<string, object|null> $services over the in-memory ones */
    public static function create(array $services = [], InMemoryUsers $users = new InMemoryUsers()): Container
    {
        return self::kernel($services, $users)->container();
    }

    /**
     * The kernel booted on it: for a test of the application as a whole, answering requests as the
     * front controller does (the questions a use case asks answered from the request too).
     *
     * @param array<string, object|null> $services over the in-memory ones
     */
    public static function kernel(array $services = [], InMemoryUsers $users = new InMemoryUsers()): Kernel
    {
        return Kernel::boot(dirname(__DIR__), [
            Users::class => $users,
            ListedUsers::class => new InMemoryListedUsers($users),
            UserProfiles::class => new InMemoryUserProfiles($users),
            ComparedUsers::class => new InMemoryComparedUsers($users),
            Passwords::class => new InMemoryPasswords(),
            Log::class => new InMemoryLog(),
            Sessions::class => new InMemorySessions(),
            Traces::class => null,
            ...$services,
        ]);
    }
}
