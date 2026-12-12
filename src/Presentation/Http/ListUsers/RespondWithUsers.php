<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Http\Respond;

/** 200: the users, each with where it is (`GET /users/{name}`): JSON, or CSV. */
final readonly class RespondWithUsers
{
    public function __construct(private Respond $respond)
    {
    }

    /**
     * The page of users in the type asked for, with `Link` to the next and the previous page (RFC
     * 8288), in both types.
     *
     * @param array{type: string, users: Listing} $listing
     */
    public function __invoke(array $listing): ResponseInterface
    {
        $page = $listing['users'];
        $rows = array_map(
            static fn (ListedUser $user): array => [
                'name' => $user->name,
                'url' => '/users/' . rawurlencode($user->name),
            ],
            $page->users,
        );
        if ($listing['type'] === 'text/csv') {
            $lines = array_map(static fn (array $row): string => "{$row['name']},{$row['url']}", $rows);
            $response = $this->respond->text(200, implode("\n", ['name,url', ...$lines]) . "\n")
                ->withHeader('Content-Type', 'text/csv; charset=utf-8');
        } else {
            $response = $this->respond->json(200, ['users' => $rows, 'page' => $page->page, 'pages' => $page->pages]);
        }
        $links = [
            ...($page->hasPrevious() ? ['<' . self::at($page->page - 1) . '>; rel="prev"'] : []),
            ...($page->hasNext() ? ['<' . self::at($page->page + 1) . '>; rel="next"'] : []),
        ];

        return ($links === [] ? $response : $response->withHeader('Link', implode(', ', $links)))
            ->withHeader('Vary', 'Accept');
    }

    private static function at(int $page): string
    {
        return $page === 1 ? '/users' : "/users?page=$page";
    }
}
