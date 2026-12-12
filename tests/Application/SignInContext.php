<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Domain\User;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the SignIn use case (features/sign_in.feature): running it, and what it answered. */
final class SignInContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When(':name signs in with the password :password')]
    public function signsIn(string $name, string $password): void
    {
        Assert::stringNotEmpty($name);
        Assert::stringNotEmpty($password);
        $this->lastResult->value = $this->pipelines->run(SignIn::class, new NameAndPassword($name, $password));
    }

    #[Then(':name is signed in')]
    public function isSignedInNow(string $name): void
    {
        $user = $this->lastResult->value;
        Assert::isInstanceOf($user, User::class);
        Assert::same($user->name->asString(), $name);
    }

    #[Then('the sign-in is refused')]
    public function theSignInIsRefused(): void
    {
        Assert::isInstanceOf($this->lastResult->value, WrongCredentials::class);
    }
}
