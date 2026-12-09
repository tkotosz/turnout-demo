<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Demo\UseCase\SignUp\Error\Problem;

/** The password: at least 8 characters. */
final readonly class CheckPassword
{
    #[NoThrow]
    public function __invoke(SignUpForm $form): string|Problem
    {
        return strlen($form->password) >= 8 ? $form->password : new Problem('at least 8 characters');
    }
}
