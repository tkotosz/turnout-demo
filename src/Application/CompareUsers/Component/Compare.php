<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\ReadModel\ComparedUser;

/** Two users compared: whether their email addresses share a domain. */
final readonly class Compare
{
    /** @param array{first: ComparedUser, second: ComparedUser} $users */
    #[NoThrow]
    public function __invoke(array $users): Comparison
    {
        ['first' => $first, 'second' => $second] = $users;

        return new Comparison($first->name, $second->name, $first->domain === $second->domain);
    }
}
