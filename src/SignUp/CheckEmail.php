<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** The email address: with an @, at least. */
final class CheckEmail
{
    #[NoThrow]
    public function __invoke(SignUp $signUp): string|Problem
    {
        return str_contains($signUp->email, '@') ? $signUp->email : new Problem('an email address, with an @');
    }
}
