<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ListUsers use case (features/list_users.feature): running it, and what it answered. */
final class ListUsersContext implements Context
{
    /** @param Pipelines $pipelines runs a use case, its steps made as the kernel makes them */
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('someone lists the users')]
    public function someoneListsTheUsers(): void
    {
        $this->lastResult->value = $this->pipelines->run(ListUsers::class, new PageOfUsers());
    }

    #[When('someone lists page :page of the users')]
    public function someoneListsAPage(int $page): void
    {
        Assert::positiveInteger($page);
        $this->lastResult->value = $this->pipelines->run(ListUsers::class, new PageOfUsers($page));
    }

    #[Then('/^they see page (\d+) of (\d+): (.+)$/')]
    public function theySeeAPageOf(int $page, int $pages, string $names): void
    {
        $listing = $this->listing($page, $pages);
        Assert::same(array_column($listing->users, 'name'), Names::listed($names));
    }

    #[Then('they see page :page of :pages, with :count users on it')]
    public function theySeeAPageWith(int $page, int $pages, int $count): void
    {
        Assert::count($this->listing($page, $pages)->users, $count);
    }

    #[Then('the audit notes :note')]
    public function theAuditNotes(string $note, Audit $audit): void
    {
        Assert::same($audit->notes, [$note]);
    }

    /** the listing the use case gave, checked to be this page of so many */
    private function listing(int $page, int $pages): Listing
    {
        $listing = $this->lastResult->value;
        Assert::isInstanceOf($listing, Listing::class);
        Assert::same([$listing->page, $listing->pages], [$page, $pages]);

        return $listing;
    }
}
