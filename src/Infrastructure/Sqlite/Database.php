<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use PDOException;
use Safe\Exceptions\SafeExceptionInterface;

use function Safe\mkdir;

/** A connection to an SQLite database, ready to use: errors as exceptions, foreign keys on. */
final class Database
{
    private function __construct()
    {
    }

    /**
     * The database in a file (its folder made when missing), or `:memory:`.
     *
     * @throws PDOException when it cannot be opened
     */
    public static function open(string $path): PDO
    {
        if ($path !== ':memory:' && !is_dir(dirname($path))) {
            try {
                mkdir(dirname($path), 0o777, true);
            } catch (SafeExceptionInterface $e) {
                throw new PDOException("Cannot make the database's folder, " . dirname($path), 0, $e);
            }
        }
        $pdo = new PDO("sqlite:$path", options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // another process writing: wait a moment rather than fail at once
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }
}
