<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Contract;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Tests\TestUser;

/**
 * A contract test: the same cases for every adapter of `Users`, the in-memory one the application
 * and port tests use and the SQLite one the application runs on. If they ever differ, the other
 * tests would pass on a store that behaves unlike the real one; this fails first.
 */
final class UsersTest extends TestCase
{
    /** @return iterable<string, array{Closure(): Users}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): Users => new InMemoryUsers()];
        yield 'SQLite' => [static function (): Users {
            $pdo = Database::open(':memory:');
            new Migrations($pdo, dirname(__DIR__, 2) . '/migrations')->run();

            return new SqliteUsers($pdo);
        }];
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testAUserKeptIsFoundByName(Closure $adapter): void
    {
        $users = $adapter();
        $ada = TestUser::of('ada', 'ada@example.com');

        self::assertEquals($ada, $users->add($ada));
        self::assertEquals($ada, $users->find('ada'));
        self::assertEquals(new UserNotFound('bob'), $users->find('bob'));
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testAnEmailAddressTakenIsNotKept(Closure $adapter): void
    {
        $users = $adapter();
        $users->add(TestUser::of('ada', 'ada@example.com'));

        self::assertEquals(
            new UserAlreadyExists('ada@example.com'),
            $users->add(TestUser::of('ada2', 'ada@example.com')),
        );
        self::assertEquals(new UserNotFound('ada2'), $users->find('ada2'));
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testTheSameNameAgainReplacesTheUserKeepingItsId(Closure $adapter): void
    {
        $users = $adapter();
        $ada = TestUser::of('ada', 'ada@example.com');
        $users->add($ada);
        $again = TestUser::of('ada', 'ada@other.com');

        $kept = $users->add(new User($users->nextId(), $again->name, $again->email));

        self::assertEquals($again, $kept, 'ada\'s id, the new email address');
        self::assertEquals([$again], $users->all());
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testTheSameUserAgainIsKeptOnce(Closure $adapter): void
    {
        $users = $adapter();
        $ada = TestUser::of('ada', 'ada@example.com');
        $users->add($ada);

        self::assertEquals($ada, $users->add($ada), 'db:seed run again: not a conflict');
        self::assertEquals([$ada], $users->all());
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testEachIdGivenIsNew(Closure $adapter): void
    {
        $users = $adapter();

        self::assertFalse($users->nextId()->equals($users->nextId()));
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testAUserKeptIsGotById(Closure $adapter): void
    {
        $users = $adapter();
        $ada = TestUser::of('ada', 'ada@example.com');
        $users->add($ada);
        $users->add(TestUser::of('alan', 'alan@example.org'));

        self::assertEquals($ada, $users->get(TestUser::id('ada')));
        self::assertNull($users->get(TestUser::id('bob')));
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testEveryUserIsGivenByName(Closure $adapter): void
    {
        $users = $adapter();
        foreach (['grace', 'ada', 'alan'] as $name) {
            $users->add(TestUser::of($name, "$name@example.com"));
        }

        self::assertSame(['ada', 'alan', 'grace'], self::names($users->all()));
    }

    /** @param Closure(): Users $adapter */
    #[DataProvider('adapters')]
    public function testAUserRemovedIsNotFound(Closure $adapter): void
    {
        $users = $adapter();
        $users->add(TestUser::of('ada', 'ada@example.com'));
        $users->add(TestUser::of('alan', 'alan@example.org'));
        $users->remove(TestUser::id('ada'));
        $users->remove(TestUser::id('bob')); // nobody: nothing happens

        self::assertEquals(new UserNotFound('ada'), $users->find('ada'));
        self::assertSame(['alan'], self::names($users->all()));
    }

    /**
     * @param list<User> $users
     * @return list<string>
     */
    private static function names(array $users): array
    {
        $names = [];
        foreach ($users as $user) {
            $names[] = $user->name->asString();
        }

        return $names;
    }
}
