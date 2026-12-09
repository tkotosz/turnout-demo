<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\DeleteUser;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\DeleteUser\Component\Deleted;
use Turnout\Demo\UseCase\DeleteUser\Component\OwnAccount;
use Turnout\Demo\UseCase\DeleteUser\Component\RemoveUser;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\NotAllowed;

/** Deleting a user's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testAUserMayDeleteTheirOwnAccountOnly(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $own = Authenticated::as($ada, Requests::matched(Requests::to('DELETE', '/users/ada'), ['name' => 'ada']));
        $other = Authenticated::as($ada, Requests::matched(Requests::to('DELETE', '/users/alan'), ['name' => 'alan']));

        self::assertSame($own, new OwnAccount()($own));
        self::assertEquals(new NotAllowed('You can delete your own account only.'), new OwnAccount()($other));
    }

    public function testTheUserIsRemoved(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $users = new InMemoryUsers([$ada, new User('alan', 'alan@example.org')]);

        $removed = new RemoveUser($users)(Authenticated::as($ada, Requests::matched(Requests::to('DELETE', '/users/ada'), ['name' => 'ada'])));

        self::assertSame($ada, $removed);
        self::assertEquals([new User('alan', 'alan@example.org')], $users->all());
        self::assertSame(204, new Deleted()($ada)->getStatusCode());
    }
}
