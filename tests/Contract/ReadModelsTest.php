<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Contract;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUser;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryComparedUsers;
use Turnout\Demo\Infrastructure\InMemoryListedUsers;
use Turnout\Demo\Infrastructure\InMemoryUserProfiles;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqliteComparedUsers;
use Turnout\Demo\Infrastructure\Sqlite\SqliteListedUsers;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUserProfiles;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Tests\TestUser;

/**
 * A contract test: the same cases for every adapter of the read models, each with the `Users` it
 * reads (in memory, the same users; SQLite, the same tables). The users are kept through `Users`,
 * then read: what the write side changes, the read side shows.
 */
final class ReadModelsTest extends TestCase
{
    /** @return iterable<string, array{Closure(): array{Users, ListedUsers, UserProfiles, ComparedUsers}}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static function (): array {
            $users = new InMemoryUsers();

            return [
                $users,
                new InMemoryListedUsers($users),
                new InMemoryUserProfiles($users),
                new InMemoryComparedUsers($users),
            ];
        }];
        yield 'SQLite' => [static function (): array {
            $pdo = Database::open(':memory:');
            new Migrations($pdo, dirname(__DIR__, 2) . '/migrations')->run();

            return [
                new SqliteUsers($pdo),
                new SqliteListedUsers($pdo),
                new SqliteUserProfiles($pdo),
                new SqliteComparedUsers($pdo),
            ];
        }];
    }

    /** @param Closure(): array{Users, ListedUsers, UserProfiles, ComparedUsers} $adapters */
    #[DataProvider('adapters')]
    public function testUsersAreListedAPageAtATimeByName(Closure $adapters): void
    {
        [$users, $listed] = $adapters();
        foreach (['grace', 'ada', 'alan'] as $name) {
            $users->add(TestUser::of($name, "$name@example.com"));
        }

        self::assertEquals(
            [new ListedUser('ada', 'ada@example.com'), new ListedUser('alan', 'alan@example.com')],
            $listed->page(0, 2),
        );
        self::assertEquals([new ListedUser('grace', 'grace@example.com')], $listed->page(2, 2));
        self::assertSame([], $listed->page(4, 2));
        self::assertSame(3, $listed->count());
    }

    /** @param Closure(): array{Users, ListedUsers, UserProfiles, ComparedUsers} $adapters */
    #[DataProvider('adapters')]
    public function testAUsersProfileIsFoundByName(Closure $adapters): void
    {
        [$users, , $profiles] = $adapters();
        $users->add(TestUser::of('ada', 'ada@example.com'));

        self::assertEquals(new UserProfile('ada', 'ada@example.com'), $profiles->find('ada'));
        self::assertEquals(new UserNotFound('bob'), $profiles->find('bob'));
    }

    /** @param Closure(): array{Users, ListedUsers, UserProfiles, ComparedUsers} $adapters */
    #[DataProvider('adapters')]
    public function testAUserComparedIsFoundByNameWithTheirEmailsDomain(Closure $adapters): void
    {
        [$users, , , $compared] = $adapters();
        $users->add(TestUser::of('ada', 'ada@example.com'));

        self::assertEquals(new ComparedUser('ada', 'example.com'), $compared->find('ada'));
        self::assertEquals(new UserNotFound('bob'), $compared->find('bob'));
    }

    /** @param Closure(): array{Users, ListedUsers, UserProfiles, ComparedUsers} $adapters */
    #[DataProvider('adapters')]
    public function testWhatTheWriteSideChangesTheReadSideShows(Closure $adapters): void
    {
        [$users, $listed, $profiles, $compared] = $adapters();
        $users->add(TestUser::of('ada', 'ada@example.com'));
        $users->add(TestUser::of('alan', 'alan@example.org'));
        $users->add(TestUser::of('grace', 'grace@other.org'));
        $users->remove(TestUser::id('alan'));

        self::assertEquals(
            [new ListedUser('ada', 'ada@example.com'), new ListedUser('grace', 'grace@other.org')],
            $listed->page(0, 10),
        );
        self::assertSame(2, $listed->count());
        self::assertEquals(new UserProfile('grace', 'grace@other.org'), $profiles->find('grace'));
        self::assertEquals(new ComparedUser('grace', 'other.org'), $compared->find('grace'));
        self::assertEquals(new UserNotFound('alan'), $profiles->find('alan'));
        self::assertEquals(new UserNotFound('alan'), $compared->find('alan'));
    }
}
