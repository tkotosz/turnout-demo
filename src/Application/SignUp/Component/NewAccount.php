<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Application\SignUp\Data\Account;
use Turnout\Demo\Application\SignUp\Data\ValidSignUp;

/** The account a checked sign-up makes. */
final readonly class NewAccount
{
    #[NoThrow]
    public function __invoke(ValidSignUp $signUp): Account
    {
        return new Account(new User($signUp->name, $signUp->email), $signUp->password);
    }
}
