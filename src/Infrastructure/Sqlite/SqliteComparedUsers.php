<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUser;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUsers;
use Turnout\Demo\Domain\UserNotFound;

/**
 * The comparison's read model: a user's name and the domain of their email address, what comes after
 * the @, from the `users` table. A database that fails throws.
 */
final readonly class SqliteComparedUsers implements ComparedUsers
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(string $name): ComparedUser|UserNotFound
    {
        $found = $this->pdo->prepare(
            "SELECT name, substr(email, instr(email, '@') + 1) AS domain FROM users WHERE name = ?",
        );
        $found->execute([$name]);
        $row = $found->fetch();

        return is_array($row) && is_string($row['name'] ?? null) && is_string($row['domain'] ?? null)
            ? new ComparedUser($row['name'], $row['domain'])
            : new UserNotFound($name);
    }
}
