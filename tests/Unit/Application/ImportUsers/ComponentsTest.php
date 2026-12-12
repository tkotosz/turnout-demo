<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\ImportUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\ImportUsers\Component\CheckRow;
use Turnout\Demo\Application\ImportUsers\Component\NewUserOfRow;
use Turnout\Demo\Application\ImportUsers\Component\RowsOf;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Data\ValidRow;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** The import's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testARowIsCheckedToItsFirstProblem(): void
    {
        $grace = TestUser::of('grace', 'grace@example.com');

        self::assertEquals(
            new ValidRow($grace->name, $grace->email),
            new CheckRow()(new Row('grace', 'grace@example.com')),
        );
        self::assertEquals(new InvalidField('name', 'at least 2 characters'), new CheckRow()(new Row('g', 'nope')));
        self::assertEquals(
            new InvalidField('email', 'an email address, with an @'),
            new CheckRow()(new Row('grace', 'nope')),
        );
    }

    public function testACheckedRowMakesANewUser(): void
    {
        $grace = TestUser::of('grace', 'grace@example.com');

        $user = new NewUserOfRow(new InMemoryUsers())(new ValidRow($grace->name, $grace->email));

        self::assertEquals(new User(new InMemoryUsers()->nextId(), $grace->name, $grace->email), $user);
    }

    public function testAnImportGivesItsRows(): void
    {
        $rows = [new Row('grace', 'grace@example.com')];

        self::assertSame($rows, new RowsOf()(new Import($rows)));
    }
}
