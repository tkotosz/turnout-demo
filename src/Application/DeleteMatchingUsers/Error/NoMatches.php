<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No user's name starts with the prefix: nothing to delete. */
final readonly class NoMatches implements DomainError
{
    #[NoThrow]
    public function __construct(public string $prefix)
    {
    }
}
