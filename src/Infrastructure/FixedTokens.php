<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use Turnout\Demo\Domain\Tokens;

/** Tokens given in the configuration, each compared in constant time. */
final readonly class FixedTokens implements Tokens
{
    /** @param array<string, string> $users the user's name, by token */
    public function __construct(private array $users)
    {
    }

    public function user(string $token): ?string
    {
        $found = null;
        foreach ($this->users as $known => $user) {
            if (hash_equals((string) $known, $token)) {
                $found = $user;
            }
        }

        return $found;
    }
}
