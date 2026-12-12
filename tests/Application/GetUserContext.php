<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The steps of the GetUser use case (features/get_user.feature): running it, and what it answered.
 * A name nobody has is checked by UsersContext, which the CompareUsers feature uses too.
 */
final class GetUserContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('someone looks up :name')]
    public function someoneLooksUp(string $name): void
    {
        Assert::stringNotEmpty($name);
        $this->lastResult->value = $this->pipelines->run(GetUser::class, new UserByName($name));
    }

    #[Then('they find :name with the email :email')]
    public function theyFind(string $name, string $email): void
    {
        Assert::eq($this->lastResult->value, TestUser::of($name, $email));
    }
}
