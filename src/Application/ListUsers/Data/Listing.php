<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;

/** A page of the users: who is on it, which page it is, and how many there are. */
final readonly class Listing
{
    /**
     * @param list<ListedUser> $users
     * @param int<1, max> $page
     * @param int<1, max> $pages at least one, an empty one when nobody is kept
     */
    #[NoThrow]
    public function __construct(public array $users, public int $page, public int $pages)
    {
    }

    #[NoThrow]
    public function hasNext(): bool
    {
        return $this->page < $this->pages;
    }

    #[NoThrow]
    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }
}
