<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

/**
 * The layers keep to themselves: the domain and the application know no way in (no HTTP, no
 * console), and each way in (`Presentation\Http`, `Presentation\Cli`) knows nothing of the other.
 *
 * Architecture rules checked by PHPStan (phpat), registered in `phpstan.dist.neon`: every
 * dependency PHPStan sees counts (imports, fully qualified names, types in PHPDoc, ...).
 */
final class Layers
{
    public function testNeitherTheDomainNorTheApplicationUsesAWayIn(): Rule
    {
        return PHPat::rule()
            ->classes(
                Selector::inNamespace('Turnout\Demo\Domain'),
                Selector::inNamespace('Turnout\Demo\Application'),
            )
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Turnout\Demo\Presentation'),
                ...self::http(),
                ...self::console(),
            )
            ->because('a use case takes a command and gives a domain result: the ways in call it');
    }

    public function testTheHttpWayInKnowsNothingOfTheConsole(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Presentation\Http'))
            ->shouldNot()
            ->dependOn()
            ->classes(...self::console())
            ->because('each way in stands on its own');
    }

    public function testTheConsoleWayInKnowsNothingOfHttp(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Presentation\Cli'))
            ->shouldNot()
            ->dependOn()
            ->classes(...self::http())
            ->because('each way in stands on its own');
    }

    /** @return list<\PHPat\Selector\SelectorInterface> */
    private static function http(): array
    {
        return [
            Selector::inNamespace('Psr\Http'),
            Selector::inNamespace('Turnout\Http'),
            Selector::inNamespace('Turnout\Demo\Presentation\Http'),
        ];
    }

    /** @return list<\PHPat\Selector\SelectorInterface> */
    private static function console(): array
    {
        return [
            Selector::inNamespace('Symfony\Component\Console'),
            Selector::inNamespace('Turnout\Console'),
            Selector::inNamespace('Turnout\Demo\Presentation\Cli'),
        ];
    }
}
