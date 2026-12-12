<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use RuntimeException;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserId;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;

/**
 * Users kept in memory, for the demo and tests; down when told to be, to show what a failing store
 * does. Their ids are counted, so a test knows them: the first made ends in 1, the next in 2.
 */
final class InMemoryUsers implements Users
{
    /** @var array<string, User> by name */
    private array $byName = [];

    /** @var int<0, max> the ids made so far */
    private int $made = 0;

    /** @param list<User> $users the users kept to begin with */
    public function __construct(array $users = [], private readonly bool $up = true)
    {
        foreach ($users as $user) {
            $this->byName[$user->name->asString()] = $user;
        }
    }

    public function nextId(): UserId
    {
        $this->made++;
        $id = UserId::from(sprintf('00000000-0000-4000-8000-%012d', $this->made));
        if ($id instanceof InvalidValue) {
            throw new RuntimeException('Cannot make a user id.');
        }

        return $id;
    }

    public function add(User $user): User|UserAlreadyExists
    {
        $this->check();
        $name = $user->name->asString();
        foreach ($this->byName as $knownName => $known) {
            if ($knownName !== $name && $known->email->equals($user->email)) {
                return new UserAlreadyExists($user->email->asString());
            }
        }
        $kept = isset($this->byName[$name]) ? new User($this->byName[$name]->id, $user->name, $user->email) : $user;
        $this->byName[$name] = $kept;

        return $kept;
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

    public function get(UserId $id): ?User
    {
        $this->check();
        foreach ($this->byName as $user) {
            if ($user->id->equals($id)) {
                return $user;
            }
        }

        return null;
    }

    public function remove(UserId $id): void
    {
        $this->check();
        foreach ($this->byName as $name => $user) {
            if ($user->id->equals($id)) {
                unset($this->byName[$name]);
            }
        }
    }

    /** @throws RuntimeException when down */
    private function check(): void
    {
        if (!$this->up) {
            throw new RuntimeException('the user store is down');
        }
    }
}
