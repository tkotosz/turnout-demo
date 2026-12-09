<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Data;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Domain\User;

/** Two users side by side, and whether their email addresses share a domain. */
final readonly class Comparison
{
    #[NoThrow]
    public function __construct(public User $first, public User $second, public bool $sameDomain)
    {
    }
}
