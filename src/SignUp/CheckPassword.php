<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** The password: at least 8 characters. */
final class CheckPassword
{
    #[NoThrow]
    public function __invoke(SignUp $signUp): string|Problem
    {
        return strlen($signUp->password) >= 8 ? $signUp->password : new Problem('at least 8 characters');
    }
}
