<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;

/** The SQLite adapters on a database in memory, made by the migrations: the same as the in-memory ones. */
final class SqliteTest extends TestCase
{
    private \PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Database::open(':memory:');
        new Migrations($this->pdo, dirname(__DIR__, 3) . '/migrations')->run();
    }

    public function testTheMigrationsRunOnceInOrder(): void
    {
        self::assertSame([], new Migrations($this->pdo, dirname(__DIR__, 3) . '/migrations')->run(), 'run already');
        self::assertSame(
            ['001-users', '002-passwords'],
            new Migrations(Database::open(':memory:'), dirname(__DIR__, 3) . '/migrations')->run(),
        );
    }

    public function testUsersAreKeptFoundPagedAndRemoved(): void
    {
        $users = new SqliteUsers($this->pdo);
        $ada = new User('ada', 'ada@example.com');

        self::assertSame($ada, $users->add($ada));
        $users->add(new User('grace', 'grace@example.com'));
        $users->add(new User('alan', 'alan@example.org'));
        self::assertEquals(
            new UserAlreadyExists('ada@example.com'),
            $users->add(new User('ada2', 'ada@example.com')),
            'an email address taken',
        );
        self::assertEquals(
            new User('ada', 'ada@other.com'),
            $users->add(new User('ada', 'ada@other.com')),
            'the same name: replaced',
        );

        self::assertEquals(new User('ada', 'ada@other.com'), $users->find('ada'));
        self::assertEquals(new UserNotFound('bob'), $users->find('bob'));
        self::assertSame(3, $users->count());
        self::assertSame(
            ['ada', 'alan'],
            array_map(static fn (User $u): string => $u->name, $users->page(0, 2)),
            'by name',
        );
        self::assertSame(['grace'], array_map(static fn (User $u): string => $u->name, $users->page(2, 2)));
        $users->remove('alan');
        self::assertSame(['ada', 'grace'], array_map(static fn (User $u): string => $u->name, $users->all()));
    }

    public function testPasswordsAreKeptAsHashesAndChecked(): void
    {
        new SqliteUsers($this->pdo)->add(new User('ada', 'ada@example.com'));
        $passwords = new SqlitePasswords($this->pdo);
        $passwords->keep('ada', 'analytical engine');

        self::assertTrue($passwords->matches('ada', 'analytical engine'));
        self::assertFalse($passwords->matches('ada', 'nope'));
        self::assertFalse($passwords->matches('bob', 'analytical engine'));
        $hash = $this->pdo->prepare('SELECT hash FROM passwords WHERE user = ?');
        $hash->execute(['ada']);
        self::assertStringStartsWith('$2y$', (string) $hash->fetchColumn(), 'a hash, not the password');
    }

    public function testAUsersPasswordGoesWithIt(): void
    {
        $users = new SqliteUsers($this->pdo);
        $users->add(new User('ada', 'ada@example.com'));
        new SqlitePasswords($this->pdo)->keep('ada', 'analytical engine');
        $users->remove('ada');

        self::assertFalse(new SqlitePasswords($this->pdo)->matches('ada', 'analytical engine'));
    }
}
