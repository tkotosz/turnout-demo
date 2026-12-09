<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/** The console commands as `vendor/bin/turnout` runs them: the project booted, the command line given. */
final class ConsoleTest extends TestCase
{
    public function testSigningUpOnTheCommandLine(): void
    {
        $tester = self::console();

        $code = $tester->run(['command' => 'users:sign-up', 'name' => 'grace', 'email' => 'grace@example.com', '-p' => 'correct horse', '--terms' => true]);

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK] Signed up grace <grace@example.com>.', $tester->getDisplay());
    }

    public function testASignUpsProblemsGoToTheErrorOutputWithExitCode2(): void
    {
        $tester = self::console();

        $code = $tester->run(['command' => 'users:sign-up', 'name' => 'g', 'email' => 'nope'], ['capture_stderr_separately' => true]);

        self::assertSame(2, $code);
        self::assertSame('', $tester->getDisplay());
        self::assertMatchesRegularExpression('/\[ERROR\] name: at least 2 characters\s+email: an email address, with an @\s+password: at least 8 characters\s+terms: accepted/', $tester->getErrorOutput());
    }

    public function testAnEmailAddressTakenFailsTheCommand(): void
    {
        $tester = self::console();

        $code = $tester->run(['command' => 'users:sign-up', 'name' => 'grace', 'email' => 'ada@example.com', '-p' => 'correct horse', '--terms' => true], ['capture_stderr_separately' => true]);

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
        file_put_contents($file, '{"rows": [{"name": "grace", "email": "grace@example.com"}, {"name": "linus", "email": "linus@example.org"}]}');
        $tester = self::console();

        $code = $tester->run(['command' => 'users:import', 'file' => $file]);
        unlink($file);

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK] Imported 2 users: grace, linus.', $tester->getDisplay());
    }

    public function testAMissingArgumentIsSymfonysUsageError(): void
    {
        $tester = self::console();

        self::assertSame(1, $tester->run(['command' => 'users:sign-up']));
        self::assertStringContainsString('Not enough arguments (missing: "name, email")', $tester->getDisplay());
    }

    private static function console(): ApplicationTester
    {
        $console = new Application();
        $console->setAutoExit(false);
        $console->addCommands(Kernel::boot(dirname(__DIR__, 2), [Traces::class => null])->commands());

        return new ApplicationTester($console);
    }
}
