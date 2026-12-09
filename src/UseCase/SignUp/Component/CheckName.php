<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Demo\UseCase\SignUp\Error\Problem;

/** The name: at least 2 characters. */
final readonly class CheckName
{
    #[NoThrow]
    public function __invoke(SignUpForm $form): string|Problem
    {
        return strlen($form->name) >= 2 ? $form->name : new Problem('at least 2 characters');
    }
}
