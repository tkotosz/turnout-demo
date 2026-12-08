<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

/** Where users are kept: in memory, for the demo. It can be down, as a database can. */
final class Users
{
    /** @var array<string, User> */
    private array $byName = [];

    /** @param list<User> $users the users kept to begin with */
    public function __construct(array $users = [], private bool $up = true)
    {
        foreach ($users as $user) {
            $this->byName[$user->name] = $user;
        }
    }

    public function add(User $user): User|UserAlreadyExists
    {
        if (!$this->up) {
            throw new \RuntimeException('the user store is down');
        }
        foreach ($this->byName as $known) {
            if ($known->email === $user->email) {
                return new UserAlreadyExists($user->email);
            }
        }
        $this->byName[$user->name] = $user;

        return $user;
    }

    /** @return list<User> */
    public function all(): array
    {
        return array_values($this->byName);
    }

    public function find(string $name): User|UserNotFound
    {
        return $this->byName[$name] ?? new UserNotFound($name);
    }
}
