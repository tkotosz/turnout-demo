<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/**
 * The steps of the DeleteMatchingUsers use case (features/delete_matching_users.feature): running
 * it, answering the question it asks, and what it answered. The answers are this context's own:
 * no other context needs them.
 */
final class DeleteMatchingUsersContext implements Context
{
    /** the answers given to the questions the use case asked */
    private ?AnswersBy $answers = null;

    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the users whose names start with :prefix are deleted, and the deletion is confirmed')]
    public function theMatchingUsersAreDeletedConfirmed(string $prefix): void
    {
        $this->deleteMatching($prefix, true);
    }

    #[When('the users whose names start with :prefix are deleted, and the deletion is not confirmed')]
    public function theMatchingUsersAreDeletedNotConfirmed(string $prefix): void
    {
        $this->deleteMatching($prefix, false);
    }

    #[Then('/^deleting (.+) was asked to be confirmed$/')]
    public function deletingWasAsked(string $names): void
    {
        Assert::notNull($this->answers);
        $listed = Names::listed($names);
        Assert::eq($this->answers->asked(), [new ConfirmDeletion($listed, TestUser::ids(...$listed))]);
        Assert::eq($this->lastResult->value, new DeletedUsers(Names::listed($names)));
    }

    #[Then('/^the deletion of (.+) is not confirmed$/')]
    public function theDeletionIsNotConfirmed(string $names): void
    {
        $listed = Names::listed($names);
        Assert::eq($this->lastResult->value, new DeletionNotConfirmed($listed, TestUser::ids(...$listed)));
    }

    #[Then('no name starts with :prefix')]
    public function noNameStartsWith(string $prefix): void
    {
        Assert::eq($this->lastResult->value, new NoMatches($prefix));
    }

    #[Then('nothing was asked')]
    public function nothingWasAsked(): void
    {
        Assert::notNull($this->answers);
        Assert::same($this->answers->asked(), []);
    }

    /** Deletes the users whose names start with the prefix, answering its question yes or no. */
    private function deleteMatching(string $prefix, bool $confirm): void
    {
        Assert::stringNotEmpty($prefix);
        $this->answers = new AnswersBy(
            Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => $confirm),
        );
        $this->lastResult->value = $this->pipelines->resolve(DeleteMatchingUsers::class)
            ->run(new DeleteMatching($prefix), null, $this->answers);
    }
}
