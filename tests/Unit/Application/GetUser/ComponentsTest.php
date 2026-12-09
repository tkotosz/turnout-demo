<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\GetUser;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\GetUser\Component\FindUser;
use Turnout\Demo\Application\GetUser\Data\UserName;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\InMemoryUsers;

/** Getting a user's component on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUserOfThatNameOrNotFound(): void
    {
        $find = new FindUser(new InMemoryUsers([new User('ada', 'ada@example.com')]));

        self::assertEquals(new User('ada', 'ada@example.com'), $find(new UserName('ada')));
        self::assertEquals(new UserNotFound('bob'), $find(new UserName('bob')));
    }
}
