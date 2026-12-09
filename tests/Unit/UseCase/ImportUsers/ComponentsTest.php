<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\ImportUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\UseCase\ImportUsers\Component\CheckRow;
use Turnout\Demo\UseCase\ImportUsers\Component\Imported;
use Turnout\Demo\UseCase\ImportUsers\Component\ReportInvalidRows;
use Turnout\Demo\UseCase\ImportUsers\Component\RowsOf;
use Turnout\Demo\UseCase\ImportUsers\Data\Import;
use Turnout\Demo\UseCase\ImportUsers\Data\Row;
use Turnout\Demo\UseCase\ImportUsers\Error\InvalidField;
use Turnout\Pipeline\Invalid;

/** The import's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testARowIsAUserOrItsFirstProblem(): void
    {
        self::assertEquals(new User('grace', 'grace@example.com'), new CheckRow()(new Row('grace', 'grace@example.com')));
        self::assertEquals(new InvalidField('name', 'at least 2 characters'), new CheckRow()(new Row('g', 'nope')));
        self::assertEquals(new InvalidField('email', 'an email address, with an @'), new CheckRow()(new Row('grace', 'nope')));
    }

    public function testAnImportGivesItsRows(): void
    {
        $rows = [new Row('grace', 'grace@example.com')];

        self::assertSame($rows, new RowsOf()(new Import($rows)));
    }

    public function testTheAnswers(): void
    {
        $imported = new Imported()([new User('a', 'a@b'), new User('c', 'c@d')]);
        $invalid = new ReportInvalidRows()(new Invalid([2 => new InvalidField('email', 'an email address, with an @')]));

        self::assertSame([201, '{"imported":2}'], [$imported->getStatusCode(), (string) $imported->getBody()]);
        self::assertSame('{"title":"Invalid rows","status":422,"errors":[{"row":3,"field":"email","problem":"an email address, with an @"}]}', (string) $invalid->getBody());
    }
}
