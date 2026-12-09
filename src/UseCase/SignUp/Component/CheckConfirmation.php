<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Demo\UseCase\SignUp\Error\Problem;

/** The password typed again: the same. */
final readonly class CheckConfirmation
{
    #[NoThrow]
    public function __invoke(SignUpForm $form): string|Problem
    {
        return $form->confirmPassword === $form->password ? $form->confirmPassword : new Problem('the same password, typed again');
    }
}
