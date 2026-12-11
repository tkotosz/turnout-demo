<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Acceptance;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use PDO;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\Sqlite\Database;
use Turnout\Demo\Infrastructure\Sqlite\Migrations;
use Turnout\Demo\Infrastructure\Sqlite\SqlitePasswords;
use Turnout\Demo\Infrastructure\Sqlite\SqliteUsers;
use Turnout\Kernel;
use Turnout\Trace\Traces;
use Webmozart\Assert\Assert;

/**
 * The `cli` suite: the scenarios tagged `@cli`, run as someone typing the console commands
 * (`vendor/bin/turnout users:…`), on a database of their own (SQLite in memory). The command line
 * has no sign-in: whether a user can sign in is read from the password store.
 */
final class CliContext implements Context
{
    private PDO $database;

    private Application $console;

    /** the last command run, its output kept */
    private ApplicationTester $ran;

    /** the exit code of the last command */
    private int $exitCode = 0;

    #[BeforeScenario]
    public function startEmpty(): void
    {
        $this->database = Database::open(':memory:');
        new Migrations($this->database, dirname(__DIR__, 2) . '/migrations')->run();
        $this->console = new Application();
        $this->console->setAutoExit(false);
        $this->console->addCommands(
            Kernel::boot(dirname(__DIR__, 2), [Traces::class => null, PDO::class => $this->database])->commands(),
        );
        $this->ran = new ApplicationTester($this->console);
        $this->exitCode = 0;
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(string $name, string $email, string $password): void
    {
        new SqliteUsers($this->database)->add(new User($name, $email));
        new SqlitePasswords($this->database)->keep($name, $password);
    }

    #[When(':name signs up with the email :email and the password :password')]
    public function signsUp(string $name, string $email, string $password): void
    {
        $this->run([
            'command' => 'users:sign-up',
            'name' => $name,
            'email' => $email,
            'password' => $password,
            '--terms' => true,
        ]);
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->run(['command' => 'users:sign-up', 'name' => $name, 'email' => $email, 'password' => $password]);
    }

    #[Then(':name has an account with the email :email')]
    public function hasAnAccountWithTheEmail(string $name, string $email): void
    {
        Assert::contains($this->users(), "$name <$email>");
    }

    #[Then(':name has no account')]
    public function hasNoAccount(string $name): void
    {
        Assert::notContains($this->users(), "$name <");
    }

    #[Then(':name can sign in with the password :password')]
    public function canSignIn(string $name, string $password): void
    {
        Assert::true(new SqlitePasswords($this->database)->matches($name, $password));
    }

    #[Then('the sign-up is refused: :email is taken')]
    public function theSignUpIsRefusedAsTaken(string $email): void
    {
        Assert::same($this->exitCode, 1);
        Assert::contains($this->ran->getErrorOutput(), "[ERROR] $email is taken.");
    }

    #[Then('the sign-up is refused with these problems:')]
    public function theSignUpIsRefusedWith(TableNode $problems): void
    {
        Assert::same($this->exitCode, 2, 'a usage error');
        $told = preg_replace('/\s+/', ' ', $this->ran->getErrorOutput());
        $expected = array_map(
            static fn (array $row): string => "{$row['field']}: {$row['problem']}",
            $problems->getColumnsHash(),
        );
        Assert::contains((string) $told, '[ERROR] ' . implode(' ', $expected));
    }

    /** `users:list`, as it prints the users: `ada <ada@example.com>`, one a line */
    private function users(): string
    {
        $list = new ApplicationTester($this->console);
        Assert::same($list->run(['command' => 'users:list']), 0);

        return $list->getDisplay();
    }

    /** @param array<string, string|bool> $input */
    private function run(array $input): void
    {
        $this->ran = new ApplicationTester($this->console);
        $this->exitCode = $this->ran->run($input, ['interactive' => false, 'capture_stderr_separately' => true]);
    }
}
