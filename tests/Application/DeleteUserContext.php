<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The steps of the DeleteUser use case (features/delete_user.feature): running it as the user
 * signed in (`Given ada has signed in`, UsersContext), and what it answered.
 */
final class DeleteUserContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $lastResult,
        private readonly SignedIn $signedIn,
    ) {
    }

    #[When(':name deletes the account of :account')]
    public function deletesTheAccountOf(string $name, string $account): void
    {
        $user = $this->signedIn->user;
        Assert::notNull($user, "$name has not signed in");
        Assert::same($user->name->asString(), $name);
        $this->lastResult->value = $this->pipelines->run(DeleteUser::class, new DeleteAccount($user, $account));
    }

    #[Then('the deletion is refused: the account of :account is not :name\'s')]
    public function theDeletionIsRefused(string $account, string $name): void
    {
        Assert::eq($this->lastResult->value, new NotYourAccount($account));
    }
}
