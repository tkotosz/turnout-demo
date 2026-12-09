<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\CompareUsers\Component;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Domain\User;

/** Two users compared: whether their email addresses share a domain. */
final readonly class Compare
{
    /** @param array{first: User, second: User} $users */
    #[NoThrow]
    public function __invoke(array $users): Comparison
    {
        ['first' => $first, 'second' => $second] = $users;

        return new Comparison($first, $second, self::domain($first) === self::domain($second));
    }

    #[NoThrow]
    private static function domain(User $user): string
    {
        return explode('@', $user->email, 2)[1] ?? '';
    }
}
