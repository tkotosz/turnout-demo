<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Turnout\Demo\Domain\User;
use Webmozart\Assert\Assert;

/** Names as a scenario lists them ("ada, alan"), and the names of users, to compare with them. */
final class Names
{
    /** @return non-empty-list<string> */
    public static function listed(string $listed): array
    {
        $names = array_values(array_filter(
            array_map(trim(...), explode(',', $listed)),
            static fn (string $name): bool => $name !== '',
        ));
        Assert::notEmpty($names);

        return $names;
    }

    /**
     * @param list<User> $users
     * @return list<string>
     */
    public static function of(array $users): array
    {
        $names = [];
        foreach ($users as $user) {
            $names[] = $user->name->asString();
        }

        return $names;
    }
}
