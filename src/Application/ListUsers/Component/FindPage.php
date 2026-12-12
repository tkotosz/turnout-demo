<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Component;

use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUsers;

/** The page of users asked for, by name, and how many pages there are. The store can be down: that throws. */
final readonly class FindPage
{
    public function __construct(private ListedUsers $users)
    {
    }

    public function __invoke(PageOfUsers $query): Listing
    {
        $pages = max(1, (int) ceil($this->users->count() / $query->perPage));

        return new Listing(
            $this->users->page(($query->page - 1) * $query->perPage, $query->perPage),
            $query->page,
            $pages,
        );
    }
}
