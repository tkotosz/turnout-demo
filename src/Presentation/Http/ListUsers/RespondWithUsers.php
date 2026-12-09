<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 200: the users, each with where it is (`GET /users/{name}`): JSON, or CSV. */
final readonly class RespondWithUsers
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param array{type: string, users: list<User>} $listing */
    public function __invoke(array $listing): ResponseInterface
    {
        $rows = array_map(static fn (User $user): array => ['name' => $user->name, 'url' => '/users/' . rawurlencode($user->name)], $listing['users']);
        if ($listing['type'] === 'text/csv') {
            $lines = array_map(static fn (array $row): string => "{$row['name']},{$row['url']}", $rows);

            return $this->respond->text(200, implode("\n", ['name,url', ...$lines]) . "\n")
                ->withHeader('Content-Type', 'text/csv; charset=utf-8')
                ->withHeader('Vary', 'Accept');
        }

        return $this->respond->json(200, ['users' => $rows])->withHeader('Vary', 'Accept');
    }
}
