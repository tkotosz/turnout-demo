<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\CompareUsers\Component;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 200: two users side by side: whether their email addresses share a domain. */
final readonly class Compare
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param array{first: User, second: User} $users */
    public function __invoke(array $users): ResponseInterface
    {
        ['first' => $first, 'second' => $second] = $users;

        return $this->respond->json(200, [
            'first' => $first->name,
            'second' => $second->name,
            'sameDomain' => self::domain($first) === self::domain($second),
        ]);
    }

    private static function domain(User $user): string
    {
        return explode('@', $user->email, 2)[1] ?? '';
    }
}
