<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The name: at least 2 characters. */
final readonly class CheckName
{
    #[NoThrow]
    public function __invoke(NewUser $form): string|Problem
    {
        return strlen($form->name) >= 2 ? $form->name : new Problem('at least 2 characters');
    }
}
