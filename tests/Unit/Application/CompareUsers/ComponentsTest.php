<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\CompareUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\CompareUsers\Component\Compare;
use Turnout\Demo\Application\CompareUsers\Component\FindCompared;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** The comparison's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testEachUserOfThePairIsFound(): void
    {
        $pair = new Pair('ada', 'bob');
        $users = new InMemoryUsers([TestUser::of('ada', 'ada@example.com')]);

        self::assertEquals(TestUser::of('ada', 'ada@example.com'), new FindCompared($users, 'first')($pair));
        self::assertEquals(new UserNotFound('bob'), new FindCompared($users, 'second')($pair));
        self::assertSame('Find the second user', (string) new FindCompared($users, 'second'));
    }

    public function testTwoUsersSideBySide(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $grace = TestUser::of('grace', 'grace@example.com');
        $alan = TestUser::of('alan', 'alan@example.org');

        self::assertEquals(new Comparison($ada, $grace, true), new Compare()(['first' => $ada, 'second' => $grace]));
        self::assertFalse(new Compare()(['first' => $ada, 'second' => $alan])->sameDomain);
    }
}
