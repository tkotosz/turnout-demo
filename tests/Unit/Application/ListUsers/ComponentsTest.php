<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\ListUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Component\FindAll;
use Turnout\Demo\Application\ListUsers\Data\AllUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;

/** The listing's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testEveryUser(): void
    {
        $users = [new User('ada', 'ada@example.com'), new User('alan', 'alan@example.org')];

        self::assertEquals($users, new FindAll(new InMemoryUsers($users))(new AllUsers()));
    }

    public function testAListingIsAudited(): void
    {
        $audit = new Audit();
        $audit([new User('ada', 'a@b'), new User('alan', 'c@d')]);

        self::assertSame(['2 users listed'], $audit->notes);
    }
}
