<?php

declare(strict_types=1);

namespace Turnout\Demo\Infrastructure;

use RuntimeException;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\UserId;

/** Tokens given in the configuration, each compared in constant time. */
final readonly class FixedTokens implements Tokens
{
    /** @var array<array-key, UserId> */
    private array $users;

    /**
     * @param array<array-key, string> $users the user's id, by token (a numeric token, like
     *                                        "12345", becomes an int key in a PHP array)
     * @throws RuntimeException an id is not a user id: a mistake in the configuration
     */
    public function __construct(array $users)
    {
        $ids = [];
        foreach ($users as $token => $user) {
            $id = UserId::from($user);
            if ($id instanceof InvalidValue) {
                throw new RuntimeException("A token's user is not a user id: $user");
            }
            $ids[$token] = $id;
        }
        $this->users = $ids;
    }

    public function user(string $token): ?UserId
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
