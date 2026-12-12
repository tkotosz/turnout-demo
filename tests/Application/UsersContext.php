<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * Shared steps: the accounts. They are set up through the adapters (the in-memory ones, in
 * TestContainer) and checked through the use cases, as a person would see them. Steps more than
 * one feature uses live in a shared context like this one, named after what it sets up. The steps
 * of one use case live in its own context.
 */
final class UsersContext implements Context
{
    /** @var array<string, string> the passwords the accounts were given, by name, for `Given ada has signed in` */
    private array $passwords = [];

    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly Users $users,
        private readonly LastResult $lastResult,
        private readonly SignedIn $signedIn,
    ) {
    }

    #[Given(':name has an account with the email :email and the password :password')]
    public function hasAnAccount(string $name, string $email, string $password, Passwords $passwords): void
    {
        $this->users->add(TestUser::of($name, $email));
        $passwords->keep(TestUser::id($name), $password);
        $this->passwords[$name] = $password;
    }

    #[Given('these users have accounts:')]
    public function theseUsersHaveAccounts(TableNode $accounts): void
    {
        foreach ($accounts->getColumnsHash() as $account) {
            $this->users->add(TestUser::of($account['name'], $account['email']));
        }
    }

    #[Given(':count more users have accounts')]
    public function moreUsersHaveAccounts(int $count): void
    {
        for ($n = 1; $n <= $count; $n++) {
            $this->users->add(TestUser::of(sprintf('user%02d', $n), sprintf('user%02d@example.net', $n)));
        }
    }

    #[Given(':name has signed in')]
    public function hasSignedIn(string $name): void
    {
        Assert::keyExists($this->passwords, $name, "$name has no account to sign in to");
        $user = $this->signIn($name, $this->passwords[$name]);
        Assert::isInstanceOf($user, User::class, "$name could not sign in");
        $this->signedIn->user = $user;
    }

    #[Then(':name has an account with the email :email')]
    public function hasAnAccountWithTheEmail(string $name, string $email): void
    {
        $user = $this->user($name);
        Assert::isInstanceOf($user, User::class, "$name has no account");
        Assert::same($user->email->asString(), $email);
    }

    #[Then(':name has no account')]
    public function hasNoAccount(string $name): void
    {
        Assert::isInstanceOf($this->user($name), UserNotFound::class);
    }

    #[Then(':name can sign in with the password :password')]
    public function canSignIn(string $name, string $password): void
    {
        Assert::isInstanceOf($this->signIn($name, $password), User::class);
    }

    #[Then(':name can no longer sign in with the password :password')]
    public function canNoLongerSignIn(string $name, string $password): void
    {
        Assert::isInstanceOf($this->signIn($name, $password), WrongCredentials::class);
    }

    #[Then('nobody is found by the name :name')]
    public function nobodyIsFound(string $name): void
    {
        Assert::eq($this->lastResult->value, new UserNotFound($name));
    }

    /** the user of this name, as the get-user use case gives them */
    private function user(string $name): mixed
    {
        Assert::stringNotEmpty($name);

        return $this->pipelines->run(GetUser::class, new UserByName($name));
    }

    /** what the sign-in use case gives for this name and password */
    private function signIn(string $name, string $password): mixed
    {
        Assert::stringNotEmpty($name);
        Assert::stringNotEmpty($password);

        return $this->pipelines->run(SignIn::class, new NameAndPassword($name, $password));
    }
}
