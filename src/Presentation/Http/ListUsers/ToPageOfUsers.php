<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Negotiation\Negotiated;
use Turnout\Http\Routing\Matched;

use function Safe\preg_match;

/** `GET /users?page=2` asks for a page of the users: the first when it names none. */
final readonly class ToPageOfUsers
{
    /** @param Negotiated<Matched<array<string, string|int>>> $request */
    public function __invoke(Negotiated $request): PageOfUsers|InvalidInput
    {
        $page = $request->value->request->getQueryParams()['page'] ?? '1';
        if (!is_string($page) || preg_match('/^[1-9][0-9]{0,8}$/D', $page) !== 1) {
            return new InvalidInput(['page' => 'a page number: 1 or more']);
        }

        return new PageOfUsers(max(1, (int) $page));
    }
}
