<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfiles;
use Turnout\Demo\Domain\UserNotFound;

/** The profiles' read model: a user's name and email address, from the `users` table. A database that fails throws. */
final readonly class SqliteUserProfiles implements UserProfiles
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(string $name): UserProfile|UserNotFound
    {
        $found = $this->pdo->prepare('SELECT name, email FROM users WHERE name = ?');
        $found->execute([$name]);
        $row = $found->fetch();

        return is_array($row) && is_string($row['name'] ?? null) && is_string($row['email'] ?? null)
            ? new UserProfile($row['name'], $row['email'])
            : new UserNotFound($name);
    }
}
