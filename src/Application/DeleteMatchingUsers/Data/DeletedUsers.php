<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** The users deleted, by name. */
final readonly class DeletedUsers
{
    /** @param non-empty-list<string> $names */
    #[NoThrow]
    public function __construct(public array $names)
    {
    }
}
