<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The terms: accepted (`yes`). */
final readonly class CheckTerms
{
    #[NoThrow]
    public function __invoke(NewUser $form): bool|Problem
    {
        return $form->terms === 'yes' ? true : new Problem('accepted');
    }
}
