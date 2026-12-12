<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Contract;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Tests\TestUser;

/**
 * A contract test: the same cases for every adapter of `Passwords`, the in-memory one the
 * application and port tests use and the SQLite one the application runs on. Each starts where ada
 * and alan have accounts (SQLite keeps a password only for a user it has).
 */
final class PasswordsTest extends TestCase
{
    /** @return iterable<string, array{Closure(): Passwords}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): Passwords => new InMemoryPasswords()];
        yield 'SQLite' => [static function (): Passwords {
            $pdo = Database::open(':memory:');
            new Migrations($pdo, dirname(__DIR__, 2) . '/migrations')->run();
            $users = new SqliteUsers($pdo);
            $users->add(TestUser::of('ada', 'ada@example.com'));
            $users->add(TestUser::of('alan', 'alan@example.org'));

            return new SqlitePasswords($pdo);
        }];
    }

    /** @param Closure(): Passwords $adapter */
    #[DataProvider('adapters')]
    public function testThePasswordKeptMatchesAndNoOtherDoes(Closure $adapter): void
    {
        $passwords = $adapter();
        $passwords->keep(TestUser::id('ada'), 'analytical engine');

        self::assertTrue($passwords->matches(TestUser::id('ada'), 'analytical engine'));
        self::assertFalse($passwords->matches(TestUser::id('ada'), 'analytical'));
        self::assertFalse($passwords->matches(TestUser::id('alan'), 'analytical engine'), 'not alan\'s');
        self::assertFalse($passwords->matches(TestUser::id('bob'), 'analytical engine'), 'nobody\'s');
    }

    /** @param Closure(): Passwords $adapter */
    #[DataProvider('adapters')]
    public function testAPasswordKeptAgainReplacesTheOldOne(Closure $adapter): void
    {
        $passwords = $adapter();
        $passwords->keep(TestUser::id('ada'), 'analytical engine');
        $passwords->keep(TestUser::id('ada'), 'difference engine');

        self::assertTrue($passwords->matches(TestUser::id('ada'), 'difference engine'));
        self::assertFalse($passwords->matches(TestUser::id('ada'), 'analytical engine'));
    }
}
