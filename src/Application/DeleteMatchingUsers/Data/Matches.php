<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** The users a prefix matches: at least one. */
final readonly class Matches
{
    /** @param non-empty-list<User> $users */
    #[NoThrow]
    public function __construct(public array $users)
    {
    }

    /** @return non-empty-list<string> */
    #[NoThrow]
    public function names(): array
    {
        $names = [];
        foreach ($this->users as $user) {
            $names[] = $user->name->asString();
        }

        return $names;
    }

    /** @return non-empty-list<string> */
    #[NoThrow]
    public function ids(): array
    {
        $ids = [];
        foreach ($this->users as $user) {
            $ids[] = $user->id->asString();
        }

        return $ids;
    }
}
