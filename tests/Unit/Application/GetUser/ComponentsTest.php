<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\GetUser;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\GetUser\Component\FindUser;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\InMemoryUserProfiles;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** Getting a user's component on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUserOfThatNameOrNotFound(): void
    {
        $find = new FindUser(new InMemoryUserProfiles(new InMemoryUsers([TestUser::of('ada', 'ada@example.com')])));

        self::assertEquals(new UserProfile('ada', 'ada@example.com'), $find(new UserByName('ada')));
        self::assertEquals(new UserNotFound('bob'), $find(new UserByName('bob')));
    }
}
