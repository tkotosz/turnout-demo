<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use PDO;
use Turnout\Console\NoInput;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Demo\Presentation\Cli\Database\AddSampleUsers;

/**
 * The database the end-to-end tests run on: SQLite in memory, its tables made and the sample
 * users added once, shared by every test; each test runs in a transaction rolled back after it
 * (`begin()`, `rollBack()`), so each starts from ada and alan.
 */
final class TestDatabase
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = Database::open(':memory:');
            new Migrations(self::$pdo, dirname(__DIR__) . '/migrations')->run();
            new AddSampleUsers(new SqliteUsers(self::$pdo), new SqlitePasswords(self::$pdo))(new NoInput());
        }

        return self::$pdo;
    }

    public static function begin(): void
    {
        self::pdo()->beginTransaction();
    }

    public static function rollBack(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }
}
