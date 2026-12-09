<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use Turnout\Demo\Tests\Stubs;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\Presentation\Http\CompareUsers\CompareUsersEndpoint;
use Turnout\Demo\Presentation\Http\GetUser\GetUserEndpoint;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Presentation\Http\ListUsers\ListUsersEndpoint;
use Turnout\Http\Negotiation\NoAcceptableType;

/** The reading endpoints, resolved with stubs: listing, getting, comparing. */
final class ReadEndpointsTest extends TestCase
{
    public function testTheListingInTheTypeAskedForAudited(): void
    {
        $container = Stubs::container();
        $list = Stubs::resolve(new ListUsersEndpoint()(), $container);

        $csv = $list(Requests::get('/users')->withHeader('Accept', 'text/csv'));

        self::assertInstanceOf(ResponseInterface::class, $csv);
        self::assertSame("name,url\nada,/users/ada\nalan,/users/alan\n", (string) $csv->getBody());
        self::assertSame(['2 users listed'], $container->get(Audit::class)->notes);
        self::assertInstanceOf(NoAcceptableType::class, $list(Requests::get('/users')->withHeader('Accept', 'image/png')));
    }

    public function testAUserOrNotFound(): void
    {
        $get = Stubs::resolve(new GetUserEndpoint()(), Stubs::container());

        $found = $get(Requests::get('/users/ada'));

        self::assertInstanceOf(ResponseInterface::class, $found);
        self::assertSame('{"name":"ada","email":"ada@example.com"}', (string) $found->getBody());
        self::assertEquals(new UserNotFound('bob'), $get(Requests::get('/users/bob')));
    }

    public function testTwoUsersComparedTheFirstNotFoundStoppingIt(): void
    {
        $container = Stubs::container();
        $compare = Stubs::resolve(new CompareUsersEndpoint()(), $container);

        $compared = $compare(Requests::get('/compare/ada/alan'));

        self::assertInstanceOf(ResponseInterface::class, $compared);
        self::assertSame('{"first":"ada","second":"alan","sameDomain":false}', (string) $compared->getBody());
        self::assertEquals(new UserNotFound('bob'), $compare(Requests::get('/compare/bob/carl')));
    }
}
