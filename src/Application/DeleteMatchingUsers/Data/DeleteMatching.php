<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** Delete the users whose name starts with the prefix (never empty: that would be everyone). */
final readonly class DeleteMatching
{
    /** @param non-empty-string $prefix */
    #[NoThrow]
    public function __construct(public string $prefix)
    {
    }
}
