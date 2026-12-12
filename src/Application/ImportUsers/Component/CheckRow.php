<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ImportUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Data\ValidRow;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\UserName;

/** A row checked: its name and email address made values, or its first problem. */
final readonly class CheckRow
{
    #[NoThrow]
    public function __invoke(Row $row): ValidRow|InvalidField
    {
        $name = UserName::from($row->name);
        if ($name instanceof InvalidValue) {
            return new InvalidField('name', $name->what);
        }
        $email = EmailAddress::from($row->email);
        if ($email instanceof InvalidValue) {
            return new InvalidField('email', $email->what);
        }

        return new ValidRow($name, $email);
    }
}
