<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\ListUsers;

use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Component\FindPage;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Every user, the listing audited on the way (`tee`). */
final readonly class ListUsers
{
    /** @return Pipeline<PageOfUsers, Listing, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PageOfUsers::class, 'List users')
            ->pipe(FindPage::class)
            ->tee(Audit::class);
    }
}
