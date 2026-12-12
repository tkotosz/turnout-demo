<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use LogicException;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserId;
use Turnout\Demo\Domain\UserName;

/**
 * A user for a test, from a name and an email address the test knows are valid. Its id comes from
 * its name: the same name, the same id, in every test.
 */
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

        return new User(self::id($name), $userName, $address);
    }

    /**
     * The ids of the test users of these names, as text.
     *
     * @return non-empty-list<string>
     */
    public static function ids(string $name, string ...$more): array
    {
        $ids = [];
        foreach ([$name, ...$more] as $name) {
            $ids[] = self::id($name)->asString();
        }

        return $ids;
    }

    /** The id of the test user of this name. */
    public static function id(string $name): UserId
    {
        $digits = md5($name);
        $id = UserId::from(sprintf(
            '%s-%s-4%s-a%s-%s',
            substr($digits, 0, 8),
            substr($digits, 8, 4),
            substr($digits, 13, 3),
            substr($digits, 17, 3),
            substr($digits, 20, 12),
        ));
        if ($id instanceof InvalidValue) {
            throw new LogicException("Cannot make the id of the test user \"$name\".");
        }

        return $id;
    }
}
