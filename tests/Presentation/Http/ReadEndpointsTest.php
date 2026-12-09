<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\ListUsers\Component\Audit;
use Turnout\Demo\Presentation\Http\CompareUsers\CompareUsersEndpoint;
use Turnout\Demo\Presentation\Http\GetUser\GetUserEndpoint;
use Turnout\Demo\Presentation\Http\ListUsers\ListUsersEndpoint;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\Tests\Responses;
use Turnout\Demo\Tests\Stubs;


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
        self::assertSame(['2 users listed, page 1 of 1'], $container->get(Audit::class)->notes);
        self::assertSame(406, Responses::status($list(Requests::get('/users')->withHeader('Accept', 'image/png'))));
    }

    public function testAUserOrNotFound(): void
    {
        $get = Stubs::resolve(new GetUserEndpoint()(), Stubs::container());

        $found = $get(Requests::get('/users/ada'));

        self::assertInstanceOf(ResponseInterface::class, $found);
        self::assertSame('{"name":"ada","email":"ada@example.com"}', (string) $found->getBody());
        self::assertSame(404, Responses::status($get(Requests::get('/users/bob'))));
    }

    public function testTwoUsersComparedTheFirstNotFoundStoppingIt(): void
    {
        $container = Stubs::container();
        $compare = Stubs::resolve(new CompareUsersEndpoint()(), $container);

        $compared = $compare(Requests::get('/compare/ada/alan'));

        self::assertInstanceOf(ResponseInterface::class, $compared);
        self::assertSame('{"first":"ada","second":"alan","sameDomain":false}', (string) $compared->getBody());
        self::assertSame(404, Responses::status($compare(Requests::get('/compare/bob/carl'))));
    }
}
