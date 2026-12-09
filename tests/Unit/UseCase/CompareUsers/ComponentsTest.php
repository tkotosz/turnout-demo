<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\CompareUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\CompareUsers\Component\Compare;
use Turnout\Demo\UseCase\CompareUsers\Component\FindCompared;
use Turnout\Demo\UseCase\CompareUsers\Data\Compared;
use Turnout\Http\Routing\Matched;

/** The comparison's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheNamesAreReadAndEachUserFound(): void
    {
        $compared = Compared::of(new Matched(Requests::get('/compare/ada/bob'), 'GET /compare/{first}/{second}', ['first' => 'ada', 'second' => 'bob']));
        $users = new InMemoryUsers([new User('ada', 'ada@example.com')]);

        self::assertEquals(new User('ada', 'ada@example.com'), new FindCompared($users, 'first')($compared));
        self::assertEquals(new UserNotFound('bob'), new FindCompared($users, 'second')($compared));
        self::assertSame('Find the second user', (string) new FindCompared($users, 'second'));
    }

    public function testTwoUsersSideBySide(): void
    {
        $response = new Compare()(['first' => new User('ada', 'ada@example.com'), 'second' => new User('grace', 'grace@example.com')]);

        self::assertSame('{"first":"ada","second":"grace","sameDomain":true}', (string) $response->getBody());
    }
}
