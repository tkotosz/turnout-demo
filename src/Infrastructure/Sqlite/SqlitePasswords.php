<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\UserId;

/** The users' passwords, as hashes, in the database's `passwords` table, by user id. */
final readonly class SqlitePasswords implements Passwords
{
    public function __construct(private PDO $pdo)
    {
    }

    public function keep(UserId $user, string $password): void
    {
        $sql = <<<'SQL'
            INSERT INTO passwords (user_id, hash) VALUES (?, ?)
            ON CONFLICT (user_id) DO UPDATE SET hash = excluded.hash
            SQL;
        $this->pdo->prepare($sql)->execute([$user->asString(), password_hash($password, PASSWORD_DEFAULT)]);
    }

    public function matches(UserId $user, string $password): bool
    {
        $hash = $this->pdo->prepare('SELECT hash FROM passwords WHERE user_id = ?');
        $hash->execute([$user->asString()]);
        $kept = $hash->fetchColumn();

        return is_string($kept) && password_verify($password, $kept);
    }
}
