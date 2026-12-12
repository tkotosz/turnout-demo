<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Domain\InvalidValue;

/** The password typed again: the same. */
final readonly class CheckConfirmation
{
    #[NoThrow]
    public function __invoke(NewUser $form): string|InvalidValue
    {
        return $form->confirmPassword === $form->password
            ? $form->confirmPassword
            : new InvalidValue('the same password, typed again');
    }
}
