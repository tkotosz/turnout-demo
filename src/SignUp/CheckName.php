<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** The name: at least 2 characters. */
final class CheckName
{
    #[NoThrow]
    public function __invoke(SignUp $signUp): string|Problem
    {
        return strlen($signUp->name) >= 2 ? $signUp->name : new Problem('at least 2 characters');
    }
}
