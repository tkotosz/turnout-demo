<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Turnout\Demo\Users\User;
use Turnout\Pipeline\NoThrow;

/** A user in a listing: the name, and where the user is (`GET /users/{name}`). */
final class Describe
{
    /** @return array{name: string, url: string} */
    #[NoThrow]
    public function __invoke(User $user): array
    {
        return ['name' => $user->name, 'url' => '/users/' . rawurlencode($user->name)];
    }
}
