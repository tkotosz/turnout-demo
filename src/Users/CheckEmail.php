<?php

declare(strict_types=1);

namespace Turnout\Demo\Users;

use Turnout\Pipeline\NoThrow;

final class CheckEmail
{
    #[NoThrow]
    public function __invoke(Request $request): string|Problem
    {
        $email = $request->body['email'] ?? '';

        return str_contains($email, '@') ? $email : new Problem('an email address, with an @');
    }
}
