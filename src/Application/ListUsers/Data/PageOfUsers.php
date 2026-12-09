<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** Asks for a page of the users kept, by name: the first by default, 20 to a page. */
final readonly class PageOfUsers
{
    /**
     * @param int<1, max> $page
     * @param int<1, 100> $perPage
     */
    #[NoThrow]
    public function __construct(public int $page = 1, public int $perPage = 20)
    {
    }
}
