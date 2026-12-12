<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;

/** The listing's read model: names and email addresses, from the `users` table. A database that fails throws. */
final readonly class SqliteListedUsers implements ListedUsers
{
    public function __construct(private PDO $pdo)
    {
    }

    public function page(int $offset, int $limit): array
    {
        $page = $this->pdo->prepare('SELECT name, email FROM users ORDER BY name LIMIT ? OFFSET ?');
        $page->bindValue(1, $limit, PDO::PARAM_INT);
        $page->bindValue(2, $offset, PDO::PARAM_INT);
        $page->execute();
        $listed = [];
        foreach ($page as $row) {
            if (is_array($row) && is_string($row['name'] ?? null) && is_string($row['email'] ?? null)) {
                $listed[] = new ListedUser($row['name'], $row['email']);
            }
        }

        return $listed;
    }

    public function count(): int
    {
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM users');
        $count->execute();

        return max(0, (int) $count->fetchColumn());
    }
}
