<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;

/** The email address, made an EmailAddress: with an @, at least. */
final readonly class CheckEmail
{
    #[NoThrow]
    public function __invoke(NewUser $form): EmailAddress|InvalidValue
    {
        return EmailAddress::from($form->email);
    }
}
