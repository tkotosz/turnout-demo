<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** The password typed again: the same. */
final class CheckConfirmation
{
    #[NoThrow]
    public function __invoke(SignUp $signUp): string|Problem
    {
        return $signUp->confirm === $signUp->password ? $signUp->confirm : new Problem('the same password, typed again');
    }
}
