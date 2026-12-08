<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Turnout\Demo\Users\User;
use Turnout\Pipeline\NoThrow;

/** The user a checked sign-up makes. The password is checked, not kept: the demo keeps no passwords. */
final class NewUser
{
    /** @param array{name: string, email: string, password: string, confirm: string, terms: bool} $fields */
    #[NoThrow]
    public function __invoke(array $fields): User
    {
        return new User($fields['name'], $fields['email']);
    }
}
