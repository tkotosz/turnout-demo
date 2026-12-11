<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Acceptance;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Tkotosz\Container\Container;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Application\GetUser\Data\UserName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\Invalid;
use Turnout\Pipeline\Pipeline;
use Webmozart\Assert\Assert;

/**
 * The `application` suite: each scenario run through the use cases, given their commands, with
 * the adapters in memory. No request, no console: what the application decides, on its own.
 */
final class ApplicationContext implements Context
{
    private Container $container;

    /** what the last use case gave: its value or its domain error */
    private mixed $result = null;

    /** the user signed in, as the sign-in use case gave them */
    private ?User $signedIn = null;

    /** @var array<string, string> the passwords the accounts were given, by name, for steps that sign in */
    private array $passwords = [];

    #[BeforeScenario]
    public function startEmpty(): void
    {
        $this->container = new Container([
            Users::class => new InMemoryUsers(),
            Passwords::class => new InMemoryPasswords(),
            Tokens::class => new FixedTokens([]),
            Log::class => new InMemoryLog(),
        ]);
        $this->result = null;
        $this->signedIn = null;
        $this->passwords = [];
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(string $name, string $email, string $password): void
    {
        $this->container->get(Users::class)->add(new User($name, $email));
        $this->container->get(Passwords::class)->keep($name, $password);
        $this->passwords[$name] = $password;
    }

    #[Given(':name has signed in')]
    public function hasSignedIn(string $name): void
    {
        Assert::keyExists($this->passwords, $name, "$name has no account to sign in to");
        $this->signsIn($name, $this->passwords[$name]);
        Assert::isInstanceOf($this->result, User::class, "$name could not sign in");
        $this->signedIn = $this->result;
    }

    #[When(':name signs up with the email :email and the password :password')]
    public function signsUp(string $name, string $email, string $password): void
    {
        $this->result = $this->run(new SignUp()(), new NewUser($name, $email, $password, $password, 'yes'));
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->result = $this->run(new SignUp()(), new NewUser($name, $email, $password, $password, ''));
    }

    #[When(':name signs up with the email :email, the password :password and the confirmation :confirmation')]
    public function signsUpConfirming(string $name, string $email, string $password, string $confirmation): void
    {
        $this->result = $this->run(new SignUp()(), new NewUser($name, $email, $password, $confirmation, 'yes'));
    }

    #[When(':name signs in with the password :password')]
    public function signsIn(string $name, string $password): void
    {
        Assert::stringNotEmpty($name);
        Assert::stringNotEmpty($password);
        $this->result = $this->run(new SignIn()(), new NameAndPassword($name, $password));
    }

    #[When(':name deletes the account of :account')]
    public function deletesTheAccountOf(string $name, string $account): void
    {
        Assert::notNull($this->signedIn, "$name is not signed in");
        Assert::same($this->signedIn->name, $name);
        $this->result = $this->run(new DeleteUser()(), new DeleteAccount($this->signedIn, $account));
    }

    #[Then(':name has an account with the email :email')]
    public function hasAnAccountWithTheEmail(string $name, string $email): void
    {
        Assert::eq($this->user($name), new User($name, $email));
    }

    #[Then(':name has no account')]
    public function hasNoAccount(string $name): void
    {
        Assert::isInstanceOf($this->user($name), UserNotFound::class);
    }

    #[Then(':name can sign in with the password :password')]
    public function canSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::isInstanceOf($this->result, User::class);
    }

    #[Then(':name can no longer sign in with the password :password')]
    public function canNoLongerSignIn(string $name, string $password): void
    {
        $this->signsIn($name, $password);
        Assert::isInstanceOf($this->result, WrongCredentials::class);
    }

    #[Then('the sign-up is refused: :email is taken')]
    public function theSignUpIsRefusedAsTaken(string $email): void
    {
        Assert::eq($this->result, new UserAlreadyExists($email));
    }

    #[Then('the sign-up is refused with these problems:')]
    public function theSignUpIsRefusedWith(TableNode $problems): void
    {
        Assert::isInstanceOf($this->result, Invalid::class);
        $told = [];
        foreach ($this->result->errors as $field => $problem) {
            Assert::isInstanceOf($problem, Problem::class);
            $told[$field] = $problem->what;
        }
        Assert::same($told, array_column($problems->getColumnsHash(), 'problem', 'field'));
    }

    #[Then(':name is signed in')]
    public function isSignedInNow(string $name): void
    {
        Assert::isInstanceOf($this->result, User::class);
        Assert::same($this->result->name, $name);
    }

    #[Then('the sign-in is refused')]
    public function theSignInIsRefused(): void
    {
        Assert::isInstanceOf($this->result, WrongCredentials::class);
    }

    #[Then('the deletion is refused: the account of :account is not :name\'s')]
    public function theDeletionIsRefused(string $account, string $name): void
    {
        Assert::eq($this->result, new NotYourAccount($account));
    }

    /** the user of this name, as the get-user use case gives them */
    private function user(string $name): mixed
    {
        Assert::stringNotEmpty($name);

        return $this->run(new GetUser()(), new UserName($name));
    }

    /**
     * A use case's pipeline, its steps made by the container, run on a command.
     *
     * @template TIn of object
     * @template TOut
     * @template TErr of DomainError
     * @param Pipeline<TIn, TOut, TErr> $pipeline
     * @param TIn $command
     * @return TOut|TErr
     */
    private function run(Pipeline $pipeline, object $command): mixed
    {
        return $pipeline->resolve($this->container->get(...))($command);
    }
}
