<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Turnout\Demo\Application\SignUp\Data\Account;
use Turnout\Demo\Application\SignUp\Data\ValidSignUp;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** The account a checked sign-up makes: a new user, given an id by the store. That can fail: it throws. */
final readonly class NewAccount
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(ValidSignUp $signUp): Account
    {
        return new Account(new User($this->users->nextId(), $signUp->name, $signUp->email), $signUp->password);
    }
}
