<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Tkotosz\Container\Container;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Kernel;

/**
 * The application's own container (config/services.php, as the kernel boots it), with
 * tests/services.php laid over it: the in-memory adapters in place of the database and the session
 * files, and no runs kept unless TURNOUT_EXAMPLES asks for the example runs. What the application
 * tests (Behat calls `create()` for each scenario, behat.php) and the port tests run on. Empty
 * unless the services given add to it, or the users given are kept; the read models read those
 * same users.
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
            ...self::services(),
            InMemoryUsers::class => $users,
            ...$services,
        ]);
    }

    /** @return array<string, string|object|null> tests/services.php's definitions */
    private static function services(): array
    {
        /** @var array<string, string|object|null> */
        return require __DIR__ . '/services.php';
    }
}
