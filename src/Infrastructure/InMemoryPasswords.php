<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\UserId;

/**
 * Passwords kept in memory as hashes (bcrypt, at its lowest cost, 4: the demo hashes on every
 * request; a real store keeps PHP's default cost).
 */
final class InMemoryPasswords implements Passwords
{
    /** @var array<string, string> hashes by user id */
    private array $hashes = [];

    public function keep(UserId $user, string $password): void
    {
        $this->hashes[$user->asString()] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    public function matches(UserId $user, string $password): bool
    {
        $hash = $this->hashes[$user->asString()] ?? null;

        return $hash !== null && password_verify($password, $hash);
    }
}
