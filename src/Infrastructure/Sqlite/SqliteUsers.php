<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use PDOStatement;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;

/** The users, kept in the database's `users` table. A database that fails throws (`PDOException`). */
final readonly class SqliteUsers implements Users
{
    public function __construct(private PDO $pdo)
    {
    }

    public function add(User $user): User|UserAlreadyExists
    {
        $taken = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND name <> ?');
        $taken->execute([$user->email, $user->name]);
        if ($taken->fetchColumn() !== false) {
            return new UserAlreadyExists($user->email);
        }
        // a user of the same name is replaced, as the in-memory store does
        $sql = <<<'SQL'
            INSERT INTO users (name, email) VALUES (?, ?)
            ON CONFLICT (name) DO UPDATE SET email = excluded.email
            SQL;
        $this->pdo->prepare($sql)->execute([$user->name, $user->email]);

        return $user;
    }

    public function all(): array
    {
        $all = $this->pdo->prepare('SELECT name, email FROM users ORDER BY name');
        $all->execute();

        return $this->users($all);
    }

    public function page(int $offset, int $limit): array
    {
        $page = $this->pdo->prepare('SELECT name, email FROM users ORDER BY name LIMIT ? OFFSET ?');
        $page->bindValue(1, $limit, PDO::PARAM_INT);
        $page->bindValue(2, $offset, PDO::PARAM_INT);
        $page->execute();

        return $this->users($page);
    }

    public function count(): int
    {
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM users');
        $count->execute();

        return max(0, (int) $count->fetchColumn());
    }

    public function find(string $name): User|UserNotFound
    {
        $found = $this->pdo->prepare('SELECT name, email FROM users WHERE name = ?');
        $found->execute([$name]);

        return $this->users($found)[0] ?? new UserNotFound($name);
    }

    public function remove(string $name): void
    {
        $this->pdo->prepare('DELETE FROM users WHERE name = ?')->execute([$name]);
    }

    /** @return list<User> */
    private function users(PDOStatement $rows): array
    {
        $users = [];
        foreach ($rows as $row) {
            if (is_array($row) && is_string($row['name'] ?? null) && is_string($row['email'] ?? null)) {
                $users[] = new User($row['name'], $row['email']);
            }
        }

        return $users;
    }
}
