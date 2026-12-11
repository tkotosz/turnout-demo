<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The password typed again: the same. */
final readonly class CheckConfirmation
{
    #[NoThrow]
    public function __invoke(NewUser $form): string|Problem
    {
        return $form->confirmPassword === $form->password
            ? $form->confirmPassword
            : new Problem('the same password, typed again');
    }
}
