<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use Closure;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Tests\TestUser;

use function Safe\chmod;
use function Safe\mkdir;
use function Safe\rmdir;
use function Safe\touch;
use function Safe\unlink;

/**
 * What only the SQLite adapters have, on a database in memory made by the migrations: the
 * migrations, the hashes kept, a user's password removed with them, a row changed by hand. What they share with the
 * in-memory adapters is the contract tests' (tests/Contract/).
 */
final class SqliteTest extends TestCase
{
    private PDO $pdo;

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

    public function testADatabaseWhoseFolderCannotBeMadeIsNotOpened(): void
    {
        $this->expectException(PDOException::class);

        self::withPhpsWarning(static fn (): PDO => Database::open('/dev/null/data/demo.sqlite'));
    }

    public function testAMigrationThatCannotBeReadIsAnError(): void
    {
        $folder = sys_get_temp_dir() . '/migrations-' . bin2hex(random_bytes(4));
        mkdir($folder);
        touch("$folder/001-users.sql");
        chmod("$folder/001-users.sql", 0o000);
        try {
            $this->expectException(RuntimeException::class);

            self::withPhpsWarning(static fn (): array => new Migrations(Database::open(':memory:'), $folder)->run());
        } finally {
            chmod("$folder/001-users.sql", 0o600);
            unlink("$folder/001-users.sql");
            rmdir($folder);
        }
    }

    public function testPasswordsAreKeptAsHashes(): void
    {
        new SqliteUsers($this->pdo)->add(TestUser::of('ada', 'ada@example.com'));
        new SqlitePasswords($this->pdo)->keep('ada', 'analytical engine');

        $hash = $this->pdo->prepare('SELECT hash FROM passwords WHERE user = ?');
        $hash->execute(['ada']);
        self::assertStringStartsWith('$2y$', (string) $hash->fetchColumn(), 'a hash, not the password');
    }

    public function testAUsersPasswordGoesWithIt(): void
    {
        $users = new SqliteUsers($this->pdo);
        $users->add(TestUser::of('ada', 'ada@example.com'));
        new SqlitePasswords($this->pdo)->keep('ada', 'analytical engine');
        $users->remove('ada');

        self::assertFalse(new SqlitePasswords($this->pdo)->matches('ada', 'analytical engine'));
    }

    public function testARowThatIsNotAValidUserIsAnError(): void
    {
        $this->pdo->exec("INSERT INTO users (name, email) VALUES ('a', 'a@example.com')");

        $this->expectExceptionObject(new RuntimeException('The stored user "a" is not valid.'));
        new SqliteUsers($this->pdo)->find('a');
    }

    /**
     * Runs what fails on purpose here: Safe throws, but PHP's warning comes first (`mkdir(): Not a
     * directory`), and is expected, not a problem of the test.
     */
    private static function withPhpsWarning(Closure $failing): mixed
    {
        set_error_handler(static fn (): bool => true, E_WARNING);
        try {
            return $failing();
        } finally {
            restore_error_handler();
        }
    }
}
