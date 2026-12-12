<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\ListUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Component\FindPage;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryListedUsers;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** The listing's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testAPageOfTheUsersByNameAndHowManyPagesThereAre(): void
    {
        $users = new InMemoryListedUsers(new InMemoryUsers([
            TestUser::of('grace', 'g@x'),
            TestUser::of('ada', 'a@x'),
            TestUser::of('alan', 'l@x'),
        ]));

        self::assertEquals(
            new Listing([new ListedUser('ada', 'a@x'), new ListedUser('alan', 'l@x')], 1, 2),
            new FindPage($users)(new PageOfUsers(1, 2)),
        );
        self::assertEquals(
            new Listing([new ListedUser('grace', 'g@x')], 2, 2),
            new FindPage($users)(new PageOfUsers(2, 2)),
        );
        self::assertEquals(
            new Listing([], 1, 1),
            new FindPage(new InMemoryListedUsers(new InMemoryUsers()))(new PageOfUsers()),
            'nobody kept: one empty page',
        );
    }

    public function testAListingIsAudited(): void
    {
        $audit = new Audit();
        $audit(new Listing([new ListedUser('ada', 'a@b'), new ListedUser('alan', 'c@d')], 1, 3));

        self::assertSame(['2 users listed, page 1 of 3'], $audit->notes);
    }
}
