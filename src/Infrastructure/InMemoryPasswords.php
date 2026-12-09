<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Domain\Passwords;

/**
 * Passwords kept in memory as hashes (bcrypt, at its lowest cost, 4: the demo hashes on every
 * request; a real store keeps PHP's default cost).
 */
final class InMemoryPasswords implements Passwords
{
    /** @var array<string, string> hashes by user */
    private array $hashes = [];

    /** @param array<string, string> $passwords the passwords kept to begin with, by user */
    public function __construct(array $passwords = [])
    {
        foreach ($passwords as $user => $password) {
            $this->keep($user, $password);
        }
    }

    public function keep(string $user, string $password): void
    {
        $this->hashes[$user] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    public function matches(string $user, string $password): bool
    {
        return isset($this->hashes[$user]) && password_verify($password, $this->hashes[$user]);
    }
}
