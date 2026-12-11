<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Cli;

use PHPUnit\Framework\TestCase;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Presentation\Cli\DeleteMatchingUsers\DeleteMatchingUsersCommand;
use Turnout\Demo\Presentation\Cli\DeleteMatchingUsers\DeleteMatchingUsersInput;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersCommand;
use Turnout\Demo\Presentation\Cli\ImportUsers\ImportUsersInput;
use Turnout\Demo\Presentation\Cli\ListUsers\ListUsersCommand;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpCommand;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpInput;
use Turnout\Demo\Tests\Stubs;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;

/** The console commands' pipelines, resolved with stubs, run on input objects: each ends with an Outcome. */
final class CommandsTest extends TestCase
{
    public function testSigningUpMakesTheUser(): void
    {
        $container = Stubs::container();

        $outcome = Stubs::resolve(new SignUpCommand()(), $container)
            ->run(new SignUpInput('grace', 'grace@example.com', 'correct horse', terms: true));

        self::assertEquals(Outcome::success('Signed up grace <grace@example.com>.'), $outcome);
        self::assertTrue($container->get(Passwords::class)->matches('grace', 'correct horse'));
    }

    public function testASignUpsProblemsAndAConflictAreAnswered(): void
    {
        $signUp = Stubs::resolve(new SignUpCommand()(), Stubs::container());

        $invalid = $signUp->run(new SignUpInput('g', 'nope', ''));
        $taken = $signUp->run(new SignUpInput('grace', 'ada@example.com', 'correct horse', terms: true));

        self::assertEquals(Outcome::invalid([
            'name' => 'at least 2 characters',
            'email' => 'an email address, with an @',
            'password' => 'at least 8 characters',
            'terms' => 'accepted',
        ]), $invalid);
        self::assertEquals(Outcome::failure('ada@example.com is taken.'), $taken);
    }

    public function testTheUsersListed(): void
    {
        self::assertEquals(
            Outcome::text('ada <ada@example.com>', 'alan <alan@example.org>'),
            Stubs::resolve(new ListUsersCommand()(), Stubs::container())->run(new NoInput()),
        );
    }

    public function testMatchingUsersDeletedOnceConfirmed(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteMatchingUsersCommand()(), $container);
        $yes = new AnswersBy(Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => true));

        self::assertEquals(
            Outcome::invalid(['confirm' => '2 users match, none deleted: answer yes, or pass --yes']),
            $delete->run(new DeleteMatchingUsersInput('a')),
        );
        self::assertEquals(
            Outcome::text()->with(Tone::Warning, 'No user\'s name starts with "z": nothing deleted.'),
            $delete->run(new DeleteMatchingUsersInput('z')),
        );
        self::assertEquals(
            Outcome::success('Deleted 2 users: ada, alan'),
            $delete->run(new DeleteMatchingUsersInput('a'), null, $yes),
        );
        self::assertSame([], $container->get(Users::class)->all());
    }

    public function testSomethingBrokeIsSaid(): void
    {
        $container = Stubs::container([Users::class => new InMemoryUsers([], up: false)]);
        $outcome = Stubs::resolve(new ListUsersCommand()(), $container)->run(new NoInput());

        self::assertSame(Outcome::FAILURE, $outcome->code);
        self::assertStringStartsWith('Something broke in FindPage: ', $outcome->messages[0]->lines[0]);
    }

    public function testUsersImportedFromAFile(): void
    {
        $import = Stubs::resolve(new ImportUsersCommand()(), Stubs::container());

        $made = $import->run(new ImportUsersInput(
            self::file('{"rows": [{"name": "grace", "email": "grace@example.com"}]}'),
        ));
        $invalid = $import->run(new ImportUsersInput(
            self::file('{"rows": [{"name": "linus", "email": "linus@example.org"}, {"name": "l", "email": "x"}]}'),
        ));
        $missing = $import->run(new ImportUsersInput('/nowhere/rows.json'));

        self::assertEquals(Outcome::success('Imported 1 user: grace.'), $made);
        self::assertSame(Outcome::INVALID, $invalid->code);
        self::assertSame(['row 2 name: at least 2 characters'], $invalid->messages[0]->lines);
        self::assertSame(
            [Outcome::INVALID, ['no file /nowhere/rows.json']],
            [$missing->code, $missing->messages[0]->lines],
        );
    }

    private static function file(string $content): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'rows');
        file_put_contents($file, $content);
        register_shutdown_function(static fn (): bool => @unlink($file));

        return $file;
    }
}
