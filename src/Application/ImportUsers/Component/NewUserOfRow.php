<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Component;

use Turnout\Demo\Application\ImportUsers\Data\ValidRow;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;

/** The user a checked row makes, given an id by the store. That can fail: it throws. */
final readonly class NewUserOfRow
{
    public function __construct(private Users $users)
    {
    }

    public function __invoke(ValidRow $row): User
    {
        return new User($this->users->nextId(), $row->name, $row->email);
    }
}
