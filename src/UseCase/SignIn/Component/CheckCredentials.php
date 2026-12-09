<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignIn\Component;

use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\UseCase\SignIn\Data\SignInForm;
use Turnout\Http\Auth\Unauthenticated;

/** The user whose name and password these are; the same answer for a wrong name and a wrong password. */
final readonly class CheckCredentials
{
    public function __construct(private Users $users, private Passwords $passwords)
    {
    }

    public function __invoke(SignInForm $form): User|Unauthenticated
    {
        $user = $this->users->find($form->name);

        return $user instanceof User && $this->passwords->matches($user->name, $form->password)
            ? $user
            : new Unauthenticated('The name or the password is wrong.', challenge: '');
    }
}
