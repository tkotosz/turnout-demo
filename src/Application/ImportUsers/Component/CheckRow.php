<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Domain\User;

/** A row made a user, or its first problem. */
final readonly class CheckRow
{
    #[NoThrow]
    public function __invoke(Row $row): User|InvalidField
    {
        return match (true) {
            strlen($row->name) < 2 => new InvalidField('name', 'at least 2 characters'),
            !str_contains($row->email, '@') => new InvalidField('email', 'an email address, with an @'),
            default => new User($row->name, $row->email),
        };
    }
}
