<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use Turnout\Demo\Tests\TestDatabase;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/** The console commands as `vendor/bin/turnout` runs them: the project booted, the command line given. */
final class ConsoleTest extends TestCase
{
    protected function setUp(): void
    {
        TestDatabase::begin();
    }

    protected function tearDown(): void
    {
        TestDatabase::rollBack();
    }

    public function testSigningUpOnTheCommandLine(): void
    {
        $tester = self::console();

        $code = $tester->run([
            'command' => 'users:sign-up',
            'name' => 'grace',
            'email' => 'grace@example.com',
            'password' => 'correct horse',
            '--terms' => true,
        ]);

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK] Signed up grace <grace@example.com>.', $tester->getDisplay());
    }

    public function testASignUpsProblemsGoToTheErrorOutputWithExitCode2(): void
    {
        $tester = self::console();

        $code = $tester->run(
            ['command' => 'users:sign-up', 'name' => 'g', 'email' => 'nope', 'password' => ''],
            ['capture_stderr_separately' => true],
        );

        self::assertSame(2, $code);
        self::assertSame('', $tester->getDisplay());
        self::assertMatchesRegularExpression(
            '/\[ERROR\] name: at least 2 characters\s+email: an email address, with an @\s+'
            . 'password: at least 8 characters\s+terms: accepted/',
            $tester->getErrorOutput(),
        );
    }

    public function testAnEmailAddressTakenFailsTheCommand(): void
    {
        $tester = self::console();

        $code = $tester->run([
            'command' => 'users:sign-up',
            'name' => 'grace',
            'email' => 'ada@example.com',
            'password' => 'correct horse',
            '--terms' => true,
        ], ['capture_stderr_separately' => true]);

        self::assertSame(1, $code);
        self::assertStringContainsString('[ERROR] ada@example.com is taken.', $tester->getErrorOutput());
    }

    public function testTheUsersListedOneALine(): void
    {
        $tester = self::console();

        self::assertSame(0, $tester->run(['command' => 'users:list']));
        self::assertSame("ada <ada@example.com>\nalan <alan@example.org>\n", $tester->getDisplay());
    }

    public function testUsersImportedFromAFile(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'rows');
        file_put_contents(
            $file,
            '{"rows": [{"name": "grace", "email": "grace@example.com"},'
            . ' {"name": "linus", "email": "linus@example.org"}]}',
        );
        $tester = self::console();

        $code = $tester->run(['command' => 'users:import', 'file' => $file]);
        unlink($file);

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK] Imported 2 users: grace, linus.', $tester->getDisplay());
    }

    public function testThePasswordNotTypedIsAskedFor(): void
    {
        $tester = self::console();
        $tester->setInputs(['correct horse']);

        $code = $tester->run([
            'command' => 'users:sign-up',
            'name' => 'grace',
            'email' => 'grace@example.com',
            '--terms' => true,
        ]);

        self::assertSame(0, $code);
        self::assertStringContainsString('Their password?', $tester->getDisplay());
        self::assertStringNotContainsString('correct horse', $tester->getDisplay(), 'hidden');
        self::assertStringContainsString('[OK] Signed up grace <grace@example.com>.', $tester->getDisplay());
    }

    public function testStepsShowsTheStepsOnTheErrorOutput(): void
    {
        $tester = self::console();

        $tester->run([
            'command' => 'users:sign-up',
            'name' => 'grace',
            'email' => 'ada@example.com',
            'password' => 'correct horse',
            '--terms' => true,
            '--steps' => true,
        ], ['capture_stderr_separately' => true]);

        self::assertMatchesRegularExpression(
            '/^  ✗ SaveAccount → UserAlreadyExists  \d+\.\d ms$/m',
            $tester->getErrorOutput(),
            'under the use case',
        );
        self::assertStringContainsString('✓ AnswerEmailTaken (answers the error)', $tester->getErrorOutput());
    }

    public function testMatchingUsersDeletedOnceConfirmedOnTheTerminal(): void
    {
        $tester = self::console();
        $tester->setInputs(['yes']);

        self::assertSame(0, $tester->run(
            ['command' => 'users:delete-matching', 'prefix' => 'a'],
            ['capture_stderr_separately' => true],
        ));
        self::assertStringContainsString('Delete these 2 users?', $tester->getDisplay());
        self::assertStringContainsString('[OK] Deleted 2 users: ada, alan', $tester->getDisplay());
        self::assertStringContainsString(
            'Deleting users 2/2 [============================] 100%',
            $tester->getErrorOutput(),
        );
    }

    public function testADeletionNotConfirmedDeletesNothingAndNamesYes(): void
    {
        $tester = self::console();
        $tester->setInputs(['no']);
        self::assertSame(2, $tester->run(['command' => 'users:delete-matching', 'prefix' => 'a']));

        $tester = self::console();
        self::assertSame(2, $tester->run(
            ['command' => 'users:delete-matching', 'prefix' => 'a'],
            ['interactive' => false],
        ));
        self::assertStringContainsString(
            '2 users match, none deleted: answer yes, or pass --yes',
            $tester->getDisplay(),
        );

        $tester = self::console();
        self::assertSame(0, $tester->run(
            ['command' => 'users:delete-matching', 'prefix' => 'a', '--yes' => true],
            ['interactive' => false],
        ));
        self::assertStringContainsString('[OK] Deleted 2 users', $tester->getDisplay());
    }

    public function testAMissingArgumentIsSymfonysUsageError(): void
    {
        $tester = self::console();

        self::assertSame(1, $tester->run(['command' => 'users:sign-up'], ['interactive' => false]));
        self::assertStringContainsString(
            'Not enough arguments (missing: "name, email, password")',
            $tester->getDisplay(),
        );
    }

    public function testTheDatabaseIsMadeAndTheSampleUsersAdded(): void
    {
        $migrate = self::console();
        $seed = self::console();

        self::assertSame(0, $migrate->run(['command' => 'db:migrate']));
        self::assertStringContainsString(
            'Nothing to migrate: the database is up to date.',
            $migrate->getDisplay(),
            'the test database is made already',
        );
        self::assertSame(0, $seed->run(['command' => 'db:seed']));
        self::assertStringContainsString('Sample users added: ada, alan.', $seed->getDisplay());
    }

    private static function console(): ApplicationTester
    {
        $console = new Application();
        $console->setAutoExit(false);
        $console->addCommands(
            Kernel::boot(dirname(__DIR__, 2), [Traces::class => null, \PDO::class => TestDatabase::pdo()])->commands(),
        );

        return new ApplicationTester($console);
    }
}
