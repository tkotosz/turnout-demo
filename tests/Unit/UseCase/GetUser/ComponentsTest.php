<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\GetUser;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\GetUser\Component\FindUser;
use Turnout\Demo\UseCase\GetUser\Component\Found;
use Turnout\Http\Routing\Matched;

/** Getting a user's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUserTheRouteNamesOrNotFound(): void
    {
        $find = new FindUser(new InMemoryUsers([new User('ada', 'ada@example.com')]));

        self::assertEquals(new User('ada', 'ada@example.com'), $find(new Matched(Requests::get('/users/ada'), 'GET /users/{name}', ['name' => 'ada'])));
        self::assertEquals(new UserNotFound('bob'), $find(new Matched(Requests::get('/users/bob'), 'GET /users/{name}', ['name' => 'bob'])));
    }

    public function testFound(): void
    {
        self::assertSame('{"name":"ada","email":"ada@example.com"}', (string) new Found()(new User('ada', 'ada@example.com'))->getBody());
    }
}
