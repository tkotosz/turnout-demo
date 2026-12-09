<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Application\SignUp\Data\Account;

/** The account a checked sign-up makes. */
final readonly class NewAccount
{
    /** @param array{name: string, email: string, password: string, confirmPassword: string, terms: bool} $fields */
    #[NoThrow]
    public function __invoke(array $fields): Account
    {
        return new Account(new User($fields['name'], $fields['email']), $fields['password']);
    }
}
