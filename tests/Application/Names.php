<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Webmozart\Assert\Assert;

/** Names as a scenario lists them: "ada, alan". */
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
}
