<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use PDOException;
use RuntimeException;
use Safe\Exceptions\SafeExceptionInterface;

use function Safe\file_get_contents;
use function Safe\glob;

/**
 * The database's tables, made by the SQL files of a folder (`migrations/001-users.sql`, …), each
 * run once, in the order of their names, and recorded in a table of its own (`migrations`).
 */
final readonly class Migrations
{
    public function __construct(private PDO $pdo, private string $folder)
    {
    }

    /**
     * Runs the files not run yet, each in a transaction of its own.
     *
     * @return list<string> the names of those it ran, in order
     * @throws PDOException when one fails: it is rolled back, and the ones after it are not run
     * @throws RuntimeException when a file cannot be read
     */
    public function run(): array
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name TEXT PRIMARY KEY, ran_at TEXT NOT NULL)');
        $names = $this->pdo->prepare('SELECT name FROM migrations');
        $names->execute();
        $done = $names->fetchAll(PDO::FETCH_COLUMN);
        $ran = [];
        foreach ($this->files() as $name => $file) {
            if (in_array($name, $done, true)) {
                continue;
            }
            try {
                $sql = file_get_contents($file);
            } catch (SafeExceptionInterface $e) {
                throw new RuntimeException("Cannot read the migration $file", 0, $e);
            }
            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec($sql);
                $this->pdo->prepare('INSERT INTO migrations (name, ran_at) VALUES (?, ?)')
                    ->execute([$name, date(DATE_ATOM)]);
                $this->pdo->commit();
            } catch (PDOException $exception) {
                $this->pdo->rollBack();
                throw $exception;
            }
            $ran[] = $name;
        }

        return $ran;
    }

    /** @return array<string, string> the files by their names (no `.sql`), sorted */
    private function files(): array
    {
        $files = [];
        try {
            $found = glob("$this->folder/*.sql");
        } catch (SafeExceptionInterface $e) {
            throw new RuntimeException("Cannot list the migrations in $this->folder", 0, $e);
        }
        foreach ($found as $file) {
            $files[basename($file, '.sql')] = $file;
        }
        ksort($files, SORT_STRING);

        return $files;
    }
}
