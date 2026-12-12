<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;

/** The users, one a line: `ada <ada@example.com>`; more than a page's, said after them. */
final readonly class PrintUsers
{
    #[NoThrow]
    public function __invoke(Listing $listing): Outcome
    {
        $text = Outcome::text(...array_map(
            static fn (ListedUser $user): string => "$user->name <$user->email>",
            $listing->users,
        ));

        return $listing->hasNext()
            ? $text->with(Tone::Note, "Page $listing->page of $listing->pages: more users are kept.")
            : $text;
    }
}
