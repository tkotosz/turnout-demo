<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\UserName;

/** The name, made a UserName: at least 2 characters. */
final readonly class CheckName
{
    #[NoThrow]
    public function __invoke(NewUser $form): UserName|InvalidValue
    {
        return UserName::from($form->name);
    }
}
