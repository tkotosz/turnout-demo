<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The password: at least 8 characters. */
final readonly class CheckPassword
{
    #[NoThrow]
    public function __invoke(NewUser $form): string|Problem
    {
        return strlen($form->password) >= 8 ? $form->password : new Problem('at least 8 characters');
    }
}
