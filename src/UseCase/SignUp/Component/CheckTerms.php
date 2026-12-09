<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Demo\UseCase\SignUp\Error\Problem;

/** The terms: accepted (`yes`). */
final readonly class CheckTerms
{
    #[NoThrow]
    public function __invoke(SignUpForm $form): bool|Problem
    {
        return $form->terms === 'yes' ? true : new Problem('accepted');
    }
}
