<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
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
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The application tests (Behat, `application` suite): the scenarios of features/ run through the
 * use cases, given their commands, on the application's own container with the in-memory
 * adapters (TestContainer). No request, no console: what the application decides, on its own.
 *
 * Behat makes the container, and this context, anew for each scenario, and gives the context and
 * each step the services they name by type (the adapters a step sets up); a step runs its use
 * case named by class, as a pipeline names it. Every step is defined here; checks use
 * webmozart/assert (PHPUnit's assertions fail outside its runner).
 */
final class ApplicationContext implements Context
{
    /** what the last use case gave: its value or its domain error */
    private mixed $result = null;

    /** the user signed in, as the sign-in use case gave them */
    private ?User $signedIn = null;

    /** @var array<string, string> the passwords the accounts were given, by name, for steps that sign in */
    private array $passwords = [];

    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(
        string $name,
        string $email,
        string $password,
        Users $users,
        Passwords $passwords,
    ): void {
        $users->add(new User($name, $email));
        $passwords->keep($name, $password);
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
        $this->result = $this->pipelines->run(SignUp::class, new NewUser($name, $email, $password, $password, 'yes'));
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->result = $this->pipelines->run(SignUp::class, new NewUser($name, $email, $password, $password, ''));
    }

    #[When(':name signs up with the email :email, the password :password and the confirmation :confirmation')]
    public function signsUpConfirming(string $name, string $email, string $password, string $confirmation): void
    {
        $this->result = $this->pipelines->run(
            SignUp::class,
            new NewUser($name, $email, $password, $confirmation, 'yes'),
        );
    }

    #[When(':name signs in with the password :password')]
    public function signsIn(string $name, string $password): void
    {
        Assert::stringNotEmpty($name);
        Assert::stringNotEmpty($password);
        $this->result = $this->pipelines->run(SignIn::class, new NameAndPassword($name, $password));
    }

    #[When(':name deletes the account of :account')]
    public function deletesTheAccountOf(string $name, string $account): void
    {
        Assert::notNull($this->signedIn, "$name has not signed in");
        Assert::same($this->signedIn->name, $name);
        $this->result = $this->pipelines->run(DeleteUser::class, new DeleteAccount($this->signedIn, $account));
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

        return $this->pipelines->run(GetUser::class, new UserName($name));
    }
}
