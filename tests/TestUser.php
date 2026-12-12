<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use LogicException;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserName;

/** A user for a test, from a name and an email address the test knows are valid. */
final class TestUser
{
    /** @throws LogicException the name or the email address is not valid: a mistake in the test */
    public static function of(string $name, string $email): User
    {
        $userName = UserName::from($name);
        $address = EmailAddress::from($email);
        if ($userName instanceof InvalidValue || $address instanceof InvalidValue) {
            throw new LogicException("The test user \"$name\" is not valid.");
        }

        return new User($userName, $address);
    }
}
