<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The email address: with an @, at least. */
final readonly class CheckEmail
{
    #[NoThrow]
    public function __invoke(NewUser $form): string|Problem
    {
        return str_contains($form->email, '@') ? $form->email : new Problem('an email address, with an @');
    }
}
