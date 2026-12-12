<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ListUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Domain\User;

/** The users, one a line: `ada <ada@example.com>`; more than a page's, said after them. */
final readonly class PrintUsers
{
    #[NoThrow]
    public function __invoke(Listing $listing): Outcome
    {
        $lines = [];
        foreach ($listing->users as $user) {
            $lines[] = "{$user->name->asString()} <{$user->email->asString()}>";
        }
        $text = Outcome::text(...$lines);

        return $listing->hasNext()
            ? $text->with(Tone::Note, "Page $listing->page of $listing->pages: more users are kept.")
            : $text;
    }
}
