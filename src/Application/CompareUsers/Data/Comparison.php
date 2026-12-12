<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Data;

use Tkotosz\NoThrow\NoThrow;

/** Two users, by name, and whether their email addresses share a domain. */
final readonly class Comparison
{
    #[NoThrow]
    public function __construct(public string $first, public string $second, public bool $sameDomain)
    {
    }
}
