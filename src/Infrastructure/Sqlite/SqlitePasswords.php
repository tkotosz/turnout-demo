<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use Turnout\Demo\Domain\Passwords;

/** The users' passwords, as hashes, in the database's `passwords` table. */
final readonly class SqlitePasswords implements Passwords
{
    public function __construct(private PDO $pdo)
    {
    }

    public function keep(string $user, string $password): void
    {
        $sql = <<<'SQL'
            INSERT INTO passwords (user, hash) VALUES (?, ?)
            ON CONFLICT (user) DO UPDATE SET hash = excluded.hash
            SQL;
        $this->pdo->prepare($sql)->execute([$user, password_hash($password, PASSWORD_DEFAULT)]);
    }

    public function matches(string $user, string $password): bool
    {
        $hash = $this->pdo->prepare('SELECT hash FROM passwords WHERE user = ?');
        $hash->execute([$user]);
        $kept = $hash->fetchColumn();

        return is_string($kept) && password_verify($password, $kept);
    }
}
