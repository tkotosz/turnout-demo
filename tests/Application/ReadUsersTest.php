<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Application\GetUser\Data\UserName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Tests\Stubs;

/** The reading use cases, resolved with stubs: listing, getting, comparing. */
final class ReadUsersTest extends TestCase
{
    private User $ada;

    private User $alan;

    protected function setUp(): void
    {
        $this->ada = new User('ada', 'ada@example.com');
        $this->alan = new User('alan', 'alan@example.org');
    }

    public function testEveryUserTheListingAudited(): void
    {
        $container = Stubs::container();

        $listing = Stubs::resolve(new ListUsers()(), $container)(new PageOfUsers());

        self::assertEquals(new Listing([$this->ada, $this->alan], 1, 1), $listing);
        self::assertSame(['2 users listed, page 1 of 1'], $container->get(Audit::class)->notes);
    }

    public function testAUserOrNotFound(): void
    {
        $get = Stubs::resolve(new GetUser()(), Stubs::container());

        self::assertEquals($this->ada, $get(new UserName('ada')));
        self::assertEquals(new UserNotFound('bob'), $get(new UserName('bob')));
    }

    public function testTwoUsersComparedTheFirstNotFoundStoppingIt(): void
    {
        $container = Stubs::container();
        $compare = Stubs::resolve($container->get(CompareUsers::class)(), $container);

        self::assertEquals(new Comparison($this->ada, $this->alan, false), $compare(new Pair('ada', 'alan')));
        self::assertEquals(new UserNotFound('bob'), $compare(new Pair('bob', 'carl')));
    }
}
