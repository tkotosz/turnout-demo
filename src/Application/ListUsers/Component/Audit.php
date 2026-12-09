<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\ListUsers\Data\Listing;

/** Notes how many users were listed: a dead end on the value track, the listing goes on unchanged. */
final class Audit
{
    /** @var list<string> */
    public array $notes = [];

    #[NoThrow]
    public function __invoke(Listing $listing): void
    {
        $this->notes[] = count($listing->users) . " users listed, page $listing->page of $listing->pages";
    }
}
