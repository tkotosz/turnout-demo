<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Domain\InvalidValue;

/** The terms: accepted (`yes`). */
final readonly class CheckTerms
{
    #[NoThrow]
    public function __invoke(NewUser $form): bool|InvalidValue
    {
        return $form->terms === 'yes' ? true : new InvalidValue('accepted');
    }
}
