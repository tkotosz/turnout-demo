<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Cli;

use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersCommand;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersInput;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Turnout\Testing\StandIn;

use function Safe\file_put_contents;
use function Safe\tempnam;
use function Safe\unlink;

/**
 * users:import: the file read into an Import, and each outcome of the import.
 * The use case is a stand-in, giving what each test says: the command's translation only.
 */
final class ImportUsersCommandTest extends TestCase
{
    public function testTheFilesRowsAreImportedAndSaid(): void
    {
        $importUsers = StandIn::giving([TestUser::of('grace', 'grace@example.com')]);

        $outcome = self::command(
            new ImportUsersInput(self::file('{"rows": [{"name": "grace", "email": "grace@example.com"}]}')),
            $importUsers,
        );

        self::assertEquals(new Import([new Row('grace', 'grace@example.com')]), $importUsers->received());
        self::assertEquals(Outcome::success('Imported 1 user: grace.'), $outcome);
    }

    public function testAnInvalidRowIsAUsageErrorCountedFromOne(): void
    {
        $invalid = new Invalid([1 => new InvalidField('name', 'at least 2 characters')]);

        $outcome = self::command(new ImportUsersInput(self::file('{"rows": []}')), StandIn::giving($invalid));

        self::assertSame(
            [Outcome::INVALID, ['row 2 name: at least 2 characters']],
            [$outcome->code, $outcome->messages[0]->lines ?? null],
        );
    }

    public function testAFileThereIsNotIsSaidWithoutTheUseCase(): void
    {
        $importUsers = StandIn::giving([]);

        $outcome = self::command(new ImportUsersInput('/nowhere/rows.json'), $importUsers);

        self::assertSame(
            [Outcome::INVALID, ['no file /nowhere/rows.json']],
            [$outcome->code, $outcome->messages[0]->lines ?? null],
        );
        $this->expectExceptionMessageIsOrContains('never ran');
        $importUsers->received();
    }

    private static function file(string $content): string
    {
        $file = tempnam(sys_get_temp_dir(), 'rows');
        file_put_contents($file, $content);
        register_shutdown_function(static function () use ($file): void {
            if (is_file($file)) {
                unlink($file);
            }
        });

        return $file;
    }

    private static function command(ImportUsersInput $input, StandIn $importUsers): Outcome
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([ImportUsers::class => $importUsers])
            ->run(ImportUsersCommand::class, $input);
    }
}
