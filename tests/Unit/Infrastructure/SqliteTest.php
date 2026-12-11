<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;

/**
 * What only the SQLite adapters have, on a database in memory made by the migrations: the
 * migrations, the hashes kept, a user's password removed with them. What they share with the
 * in-memory adapters is the contract tests' (tests/Contract/).
 */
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

    public function testPasswordsAreKeptAsHashes(): void
    {
        new SqliteUsers($this->pdo)->add(new User('ada', 'ada@example.com'));
        new SqlitePasswords($this->pdo)->keep('ada', 'analytical engine');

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
