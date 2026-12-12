<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use RuntimeException;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;

/** Users kept in memory, for the demo and tests; down when told to be, to show what a failing store does. */
final class InMemoryUsers implements Users
{
    /** @var array<string, User> by name */
    private array $byName = [];

    /** @param list<User> $users the users kept to begin with */
    public function __construct(array $users = [], private readonly bool $up = true)
    {
        foreach ($users as $user) {
            $this->byName[$user->name->asString()] = $user;
        }
    }

    public function add(User $user): User|UserAlreadyExists
    {
        $this->check();
        foreach ($this->byName as $known) {
            if ($known->email->equals($user->email)) {
                return new UserAlreadyExists($user->email->asString());
            }
        }
        $this->byName[$user->name->asString()] = $user;

        return $user;
    }

    public function all(): array
    {
        $this->check();
        $byName = $this->byName;
        ksort($byName, SORT_STRING);

        return array_values($byName);
    }

    public function page(int $offset, int $limit): array
    {
        $this->check();
        $byName = $this->byName;
        ksort($byName, SORT_STRING);

        return array_values(array_slice($byName, $offset, $limit));
    }

    public function count(): int
    {
        $this->check();

        return count($this->byName);
    }

    public function find(string $name): User|UserNotFound
    {
        $this->check();

        return $this->byName[$name] ?? new UserNotFound($name);
    }

    public function remove(string $name): void
    {
        $this->check();
        unset($this->byName[$name]);
    }

    /** @throws RuntimeException when down */
    private function check(): void
    {
        if (!$this->up) {
            throw new RuntimeException('the user store is down');
        }
    }
}
