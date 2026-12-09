<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** The names of the two users to compare. */
final readonly class Pair
{
    /**
     * @param non-empty-string $first
     * @param non-empty-string $second
     */
    #[NoThrow]
    public function __construct(public string $first, public string $second)
    {
    }
}
