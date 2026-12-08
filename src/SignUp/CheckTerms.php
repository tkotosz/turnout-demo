<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Pipeline\NoThrow;

/** The terms: accepted (`yes`). */
final class CheckTerms
{
    #[NoThrow]
    public function __invoke(SignUp $signUp): bool|Problem
    {
        return $signUp->terms === 'yes' ? true : new Problem('accepted');
    }
}
