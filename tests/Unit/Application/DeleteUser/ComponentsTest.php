<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\DeleteUser;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\DeleteUser\Component\OwnAccount;
use Turnout\Demo\Application\DeleteUser\Component\RemoveUser;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;

/** Deleting a user's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testAUserMayDeleteTheirOwnAccountOnly(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $own = new DeleteAccount($ada, 'ada');

        self::assertSame($own, new OwnAccount()($own));
        self::assertEquals(new NotYourAccount('alan'), new OwnAccount()(new DeleteAccount($ada, 'alan')));
    }

    public function testTheUserIsRemoved(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $users = new InMemoryUsers([$ada, new User('alan', 'alan@example.org')]);

        self::assertSame($ada, new RemoveUser($users)(new DeleteAccount($ada, 'ada')));
        self::assertEquals([new User('alan', 'alan@example.org')], $users->all());
    }
}
