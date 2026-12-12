<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure\Sqlite;

use PDO;
use PDOStatement;
use Random\RandomException;
use RuntimeException;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserId;
use Turnout\Demo\Domain\UserName;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;

/**
 * The users, kept in the database's `users` table, each with a random id (a UUID, version 4). A
 * database that fails throws (`PDOException`), and so does a row that is not a valid user
 * (`RuntimeException`): the table was changed by hand.
 */
final readonly class SqliteUsers implements Users
{
    public function __construct(private PDO $pdo)
    {
    }

    public function nextId(): UserId
    {
        try {
            $bytes = random_bytes(16);
        } catch (RandomException $e) {
            throw new RuntimeException('No random data to make a user id from.', 0, $e);
        }
        // the version (4) and the variant (10xx) a random UUID has
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);
        $id = UserId::from(vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4)));
        if ($id instanceof InvalidValue) {
            throw new RuntimeException('Cannot make a user id.');
        }

        return $id;
    }

    public function add(User $user): User|UserAlreadyExists
    {
        $taken = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND name <> ?');
        $taken->execute([$user->email->asString(), $user->name->asString()]);
        if ($taken->fetchColumn() !== false) {
            return new UserAlreadyExists($user->email->asString());
        }
        // a user of the same name is replaced, keeping its id, as the in-memory store does
        $kept = $this->find($user->name->asString());
        if ($kept instanceof User) {
            $this->pdo->prepare('UPDATE users SET email = ? WHERE id = ?')
                ->execute([$user->email->asString(), $kept->id->asString()]);

            return new User($kept->id, $user->name, $user->email);
        }
        $this->pdo->prepare('INSERT INTO users (id, name, email) VALUES (?, ?, ?)')
            ->execute([$user->id->asString(), $user->name->asString(), $user->email->asString()]);

        return $user;
    }

    public function all(): array
    {
        $all = $this->pdo->prepare('SELECT id, name, email FROM users ORDER BY name');
        $all->execute();

        return $this->users($all);
    }

    public function page(int $offset, int $limit): array
    {
        $page = $this->pdo->prepare('SELECT id, name, email FROM users ORDER BY name LIMIT ? OFFSET ?');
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
        $found = $this->pdo->prepare('SELECT id, name, email FROM users WHERE name = ?');
        $found->execute([$name]);

        return $this->users($found)[0] ?? new UserNotFound($name);
    }

    public function get(UserId $id): ?User
    {
        $found = $this->pdo->prepare('SELECT id, name, email FROM users WHERE id = ?');
        $found->execute([$id->asString()]);

        return $this->users($found)[0] ?? null;
    }

    public function remove(UserId $id): void
    {
        $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id->asString()]);
    }

    /**
     * @return list<User>
     * @throws RuntimeException a row is not a valid user
     */
    private function users(PDOStatement $rows): array
    {
        $users = [];
        foreach ($rows as $row) {
            if (
                is_array($row)
                && is_string($row['id'] ?? null)
                && is_string($row['name'] ?? null)
                && is_string($row['email'] ?? null)
            ) {
                $users[] = self::user($row['id'], $row['name'], $row['email']);
            }
        }

        return $users;
    }

    /** @throws RuntimeException the id, the name or the email address is not valid */
    private static function user(string $id, string $name, string $email): User
    {
        $userId = UserId::from($id);
        $userName = UserName::from($name);
        $address = EmailAddress::from($email);
        if ($userId instanceof InvalidValue || $userName instanceof InvalidValue || $address instanceof InvalidValue) {
            throw new RuntimeException("The stored user \"$name\" is not valid.");
        }

        return new User($userId, $userName, $address);
    }
}
