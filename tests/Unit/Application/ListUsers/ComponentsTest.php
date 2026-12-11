<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\ListUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Component\FindPage;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;

/** The listing's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testAPageOfTheUsersByNameAndHowManyPagesThereAre(): void
    {
        $users = new InMemoryUsers([new User('grace', 'g@x'), new User('ada', 'a@x'), new User('alan', 'l@x')]);

        self::assertEquals(
            new Listing([new User('ada', 'a@x'), new User('alan', 'l@x')], 1, 2),
            new FindPage($users)(new PageOfUsers(1, 2)),
        );
        self::assertEquals(new Listing([new User('grace', 'g@x')], 2, 2), new FindPage($users)(new PageOfUsers(2, 2)));
        self::assertEquals(
            new Listing([], 1, 1),
            new FindPage(new InMemoryUsers())(new PageOfUsers()),
            'nobody kept: one empty page',
        );
    }

    public function testAListingIsAudited(): void
    {
        $audit = new Audit();
        $audit(new Listing([new User('ada', 'a@b'), new User('alan', 'c@d')], 1, 3));

        self::assertSame(['2 users listed, page 1 of 3'], $audit->notes);
    }
}
