<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the SignUp use case (features/sign_up.feature): running it, and what it answered. */
final class SignUpContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When(':name signs up with the email :email and the password :password')]
    public function signsUp(string $name, string $email, string $password): void
    {
        $this->signUp(new NewUser($name, $email, $password, $password, 'yes'));
    }

    #[When(':name signs up with the email :email and the password :password without accepting the terms')]
    public function signsUpWithoutTheTerms(string $name, string $email, string $password): void
    {
        $this->signUp(new NewUser($name, $email, $password, $password, ''));
    }

    #[When(':name signs up with the email :email, the password :password and the confirmation :confirmation')]
    public function signsUpConfirming(string $name, string $email, string $password, string $confirmation): void
    {
        $this->signUp(new NewUser($name, $email, $password, $confirmation, 'yes'));
    }

    #[Then('the sign-up is refused: :email is taken')]
    public function theSignUpIsRefusedAsTaken(string $email): void
    {
        Assert::eq($this->lastResult->value, UserAlreadyExists::email($email));
    }

    #[Then('the sign-up is refused: the name :name is taken')]
    public function theSignUpIsRefusedAsNameTaken(string $name): void
    {
        Assert::eq($this->lastResult->value, UserAlreadyExists::name($name));
    }

    #[Then('the sign-up is refused with these problems:')]
    public function theSignUpIsRefusedWith(TableNode $problems): void
    {
        $refused = $this->lastResult->value;
        Assert::isInstanceOf($refused, Invalid::class);
        $told = [];
        foreach ($refused->errors as $field => $problem) {
            Assert::isInstanceOf($problem, InvalidValue::class);
            $told[$field] = $problem->what;
        }
        Assert::same($told, array_column($problems->getColumnsHash(), 'problem', 'field'));
    }

    private function signUp(NewUser $newUser): void
    {
        $this->lastResult->value = $this->pipelines->run(SignUp::class, $newUser);
    }
}
