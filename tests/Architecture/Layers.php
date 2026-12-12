<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Architecture;

use Generator;
use PDO;
use PDOException;
use PDOStatement;
use PHPat\Selector\Selector;
use PHPat\Selector\SelectorInterface;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Random\RandomException;
use RuntimeException;
use Stringable;
use Throwable;

/**
 * The layers keep to themselves. The domain, the application and the adapters may use only what
 * is listed for them (anything else, a package or a class of PHP's, fails): dependencies point
 * inward, and no way in, HTTP or console, is among them. Each way in (`Presentation\Http`,
 * `Presentation\Cli`) knows nothing of the other.
 *
 * Architecture rules checked by PHPStan (phpat), registered in `phpstan.dist.neon`: every
 * dependency PHPStan sees counts (imports, fully qualified names, types in PHPDoc, ...).
 */
final class Layers
{
    public function testTheDomainUsesOnlyItselfAndThePipeline(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Domain'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Turnout\Demo\Domain'),
                Selector::classname(RuntimeException::class),
                ...self::pipeline(),
            )
            ->because('the domain is what the other layers build on');
    }

    public function testTheApplicationUsesOnlyTheDomainAndThePipeline(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Application'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Turnout\Demo\Domain'),
                Selector::inNamespace('Turnout\Demo\Application'),
                // a read model's store can be down, as the domain's
                Selector::classname(RuntimeException::class),
                Selector::classname(Generator::class),
                Selector::classname(Stringable::class),
                Selector::classname(Throwable::class),
                ...self::pipeline(),
            )
            ->because('a use case takes a command and gives a domain result; the container picks the adapters');
    }

    public function testTheAdaptersUseOnlyTheDomainAndTheDatabase(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Infrastructure'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Turnout\Demo\Domain'),
                Selector::inNamespace('Turnout\Demo\Infrastructure'),
                // the read models of the use cases that only read: the interfaces and what they give
                Selector::classname('/^Turnout\\\\Demo\\\\Application\\\\\\w+\\\\ReadModel\\\\/', true),
                Selector::classname(PDO::class),
                Selector::classname(PDOException::class),
                Selector::classname(PDOStatement::class),
                Selector::inNamespace('Safe\Exceptions'),
                Selector::classname(RuntimeException::class),
                // random data, for an id
                Selector::classname(RandomException::class),
            )
            ->because('an adapter implements a domain interface or a read model\'s; the ways in call the application');
    }

    public function testTheHttpWayInKnowsNothingOfTheConsole(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Presentation\Http'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Symfony\Component\Console'),
                Selector::inNamespace('Turnout\Console'),
                Selector::inNamespace('Turnout\Demo\Presentation\Cli'),
            )
            ->because('each way in stands on its own');
    }

    public function testTheConsoleWayInKnowsNothingOfHttp(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Turnout\Demo\Presentation\Cli'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Psr\Http'),
                Selector::inNamespace('Turnout\Http'),
                Selector::inNamespace('Turnout\Demo\Presentation\Http'),
            )
            ->because('each way in stands on its own');
    }

    /**
     * The library the domain and the use cases are written with: pipelines and domain errors, and
     * the mark of code that throws nothing.
     *
     * @return list<SelectorInterface>
     */
    private static function pipeline(): array
    {
        return [
            Selector::inNamespace('Turnout\Pipeline'),
            Selector::inNamespace('Tkotosz\NoThrow'),
        ];
    }
}
