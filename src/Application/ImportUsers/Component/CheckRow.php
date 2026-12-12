<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserName;

/** A row made a user, or its first problem. */
final readonly class CheckRow
{
    #[NoThrow]
    public function __invoke(Row $row): User|InvalidField
    {
        $name = UserName::from($row->name);
        if ($name instanceof InvalidValue) {
            return new InvalidField('name', $name->what);
        }
        $email = EmailAddress::from($row->email);
        if ($email instanceof InvalidValue) {
            return new InvalidField('email', $email->what);
        }

        return new User($name, $email);
    }
}
