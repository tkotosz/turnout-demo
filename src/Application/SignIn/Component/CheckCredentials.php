<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignIn\Component;

use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** The user whose name and password these are; the same answer for a wrong name and a wrong password. */
final readonly class CheckCredentials
{
    public function __construct(private Users $users, private Passwords $passwords)
    {
    }

    public function __invoke(NameAndPassword $given): User|WrongCredentials
    {
        $user = $this->users->find($given->name);

        return $user instanceof User && $this->passwords->matches($user->name->asString(), $given->password)
            ? $user
            : new WrongCredentials();
    }
}
