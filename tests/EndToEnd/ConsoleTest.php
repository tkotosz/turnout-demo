<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Turnout\Demo\Tests\TestDatabase;
use Turnout\Kernel;
use Turnout\Pipeline\Observer;
use Turnout\Testing\CommandLines;
use Turnout\Trace\Traces;

use function Safe\exec;
use function Safe\json_decode;
use function Safe\mkdir;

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

    public function testMatchingUsersDeletedOnceConfirmedOnTheTerminal(): void
    {
        $tester = self::console();
        $tester->setInputs(['yes']);

        self::assertSame(0, $tester->run(
            ['command' => 'users:delete-matching', 'prefix' => 'a'],
            ['capture_stderr_separately' => true],
        ));
        self::assertStringContainsString('Delete these 2 users?', $tester->getErrorOutput());
        self::assertStringNotContainsString('Delete these', $tester->getDisplay(), 'asked on the error output');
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

    public function testRunWithoutATerminalNothingIsAskedAndNothingDeleted(): void
    {
        $folder = sys_get_temp_dir() . '/turnout-demo-' . bin2hex(random_bytes(4));
        mkdir($folder);
        $environment = ['DATABASE_PATH' => $folder . '/demo.sqlite', 'TURNOUT_TRACES' => $folder . '/traces'];
        $root = dirname(__DIR__, 2);
        $turnout = [PHP_BINARY, $root . '/vendor/bin/turnout'];
        try {
            CommandLines::process([...$turnout, 'db:migrate'], $root, $environment);
            CommandLines::process([...$turnout, 'db:seed'], $root, $environment);

            // as an agent or cron runs it: the standard input closed, no -n
            $ran = CommandLines::process([...$turnout, 'users:delete-matching', 'a'], $root, $environment);
            $listed = CommandLines::process([...$turnout, 'users:list', '--format', 'json'], $root, $environment);
        } finally {
            exec('rm -rf ' . escapeshellarg($folder));
        }

        self::assertSame(2, $ran->code);
        self::assertStringNotContainsString('Delete these', $ran->output . $ran->errors, 'not asked');
        self::assertStringContainsString('none deleted: answer yes, or pass --yes', $ran->errors);
        self::assertSame(
            ['ada <ada@example.com>', 'alan <alan@example.org>'],
            json_decode($listed->output, true),
            'nothing deleted',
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
            Kernel::boot(dirname(__DIR__, 2), [
                Traces::class => null,
                Observer::class => null,
                PDO::class => TestDatabase::pdo(),
            ])->commands(),
        );

        return new ApplicationTester($console);
    }
}
