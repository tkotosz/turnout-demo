<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

final class Found
{
    #[NoThrow]
    public function __invoke(User $user): Response
    {
        return new Response(200, "$user->name <$user->email>");
    }
}
