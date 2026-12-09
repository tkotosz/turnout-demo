<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Demo\UseCase\SignUp\Error\Problem;

/** The email address: with an @, at least. */
final readonly class CheckEmail
{
    #[NoThrow]
    public function __invoke(SignUpForm $form): string|Problem
    {
        return str_contains($form->email, '@') ? $form->email : new Problem('an email address, with an @');
    }
}
