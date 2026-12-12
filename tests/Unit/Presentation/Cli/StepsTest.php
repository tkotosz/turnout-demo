<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Cli;

use PHPUnit\Framework\TestCase;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Presentation\Cli\Answer\AnswerEmailTaken;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersInput;
use Turnout\Demo\Presentation\Cli\ImportUsers\ReadFile;
use Turnout\Demo\Presentation\Cli\ImportUsers\ReportInvalidRows;
use Turnout\Demo\Presentation\Cli\ImportUsers\ReportUnreadable;
use Turnout\Demo\Presentation\Cli\ImportUsers\SayImported;
use Turnout\Demo\Presentation\Cli\ImportUsers\UnreadableFile;
use Turnout\Demo\Presentation\Cli\ListUsers\PrintUsers;
use Turnout\Demo\Presentation\Cli\ListUsers\ToPageOfUsers;
use Turnout\Demo\Presentation\Cli\SignUp\ReportProblems;
use Turnout\Demo\Presentation\Cli\SignUp\SaySignedUp;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpInput;
use Turnout\Demo\Presentation\Cli\SignUp\ToNewUser;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Invalid;

use function Safe\file_put_contents;
use function Safe\tempnam;
use function Safe\unlink;

/** The console presentation's steps between a command line and a use case, each on its own. */
final class StepsTest extends TestCase
{
    public function testACommandLineMadeACommand(): void
    {
        self::assertEquals(
            new NewUser('grace', 'grace@example.com', 'correct horse', 'correct horse', 'yes'),
            new ToNewUser()(new SignUpInput('grace', 'grace@example.com', 'correct horse', terms: true)),
        );
        self::assertSame(
            '',
            new ToNewUser()(new SignUpInput('grace', 'grace@example.com', 'correct horse'))->terms,
            'the terms not accepted',
        );
        self::assertEquals(new PageOfUsers(1, 100), new ToPageOfUsers()(new NoInput()));
    }

    public function testResultsSaid(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $alan = TestUser::of('alan', 'alan@example.org');

        self::assertEquals(Outcome::success('Signed up ada <ada@example.com>.'), new SaySignedUp()($ada));
        self::assertEquals(
            Outcome::text('ada <ada@example.com>', 'alan <alan@example.org>'),
            new PrintUsers()(new Listing(
                [new ListedUser('ada', 'ada@example.com'), new ListedUser('alan', 'alan@example.org')],
                1,
                1,
            )),
        );
        self::assertEquals(
            Outcome::text('ada <ada@example.com>')->with(Tone::Note, 'Page 1 of 2: more users are kept.'),
            new PrintUsers()(new Listing([new ListedUser('ada', 'ada@example.com')], 1, 2)),
        );
        self::assertEquals(Outcome::success('Imported 2 users: ada, alan.'), new SayImported()([$ada, $alan]));
        self::assertEquals(Outcome::success('Imported 1 user: ada.'), new SayImported()([$ada]));
        self::assertEquals(Outcome::success('Imported 0 users.'), new SayImported()([]));
    }

    public function testErrorsAnswered(): void
    {
        self::assertEquals(
            Outcome::invalid(['name' => 'at least 2 characters']),
            new ReportProblems()(new Invalid(['name' => new InvalidValue('at least 2 characters')])),
        );
        self::assertEquals(
            Outcome::invalid(['row 2 email' => 'an email address, with an @']),
            new ReportInvalidRows()(new Invalid([1 => new InvalidField('email', 'an email address, with an @')])),
        );
        $unreadable = new ReportUnreadable()(new UnreadableFile(['no file x.json']));
        self::assertSame([Outcome::INVALID, ['no file x.json']], [$unreadable->code, $unreadable->messages[0]->lines]);
        self::assertEquals(
            Outcome::failure('ada@example.com is taken.'),
            new AnswerEmailTaken()(new UserAlreadyExists('ada@example.com')),
        );
    }

    public function testAFileReadIntoAnImport(): void
    {
        $file = self::file('{"rows": [{"name": "grace", "email": "grace@example.com"}, {"name": "linus"}]}');

        self::assertEquals(
            new Import([new Row('grace', 'grace@example.com'), new Row('linus')]),
            new ReadFile()(new ImportUsersInput($file)),
        );
    }

    public function testAFileAnImportCannotRead(): void
    {
        $missing = new ReadFile()(new ImportUsersInput('/nowhere/rows.json'));
        $notJson = new ReadFile()(new ImportUsersInput(self::file('rows')));
        $notRows = new ReadFile()(new ImportUsersInput(self::file('{"rows": "grace"}')));

        self::assertEquals(new UnreadableFile(['no file /nowhere/rows.json']), $missing);
        self::assertInstanceOf(UnreadableFile::class, $notJson);
        self::assertStringStartsWith('the file is not JSON', $notJson->problems[0]);
        self::assertInstanceOf(UnreadableFile::class, $notRows);
        self::assertStringStartsWith('rows: The value given does not match', $notRows->problems[0]);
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
}
