<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteUser\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** A user asks to delete an account: whose, by its name. */
final readonly class DeleteAccount
{
    #[NoThrow]
    public function __construct(public User $by, public string $name)
    {
    }
}
