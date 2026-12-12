<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\SignUp\Component;

use Turnout\Demo\Application\SignUp\Data\Account;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\Users;

/** Keeps the user, then their password; an email address taken keeps neither. The stores can be down: that throws. */
final readonly class SaveAccount
{
    public function __construct(private Users $users, private Passwords $passwords)
    {
    }

    public function __invoke(Account $account): User|UserAlreadyExists
    {
        $saved = $this->users->add($account->user);
        if ($saved instanceof User) {
            $this->passwords->keep($saved->name->asString(), $account->password);
        }

        return $saved;
    }
}
