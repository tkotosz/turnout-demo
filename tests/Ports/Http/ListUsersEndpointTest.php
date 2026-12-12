<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Http\ListUsers\ListUsersEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * GET /users: the page asked for, and the listing in the type the client accepts.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class ListUsersEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheListingIsAnsweredInTheTypeAskedFor(): void
    {
        $listUsers = StandIn::giving(
            new Listing([new ListedUser('ada', 'ada@example.com'), new ListedUser('alan', 'alan@example.org')], 1, 1),
        );

        $json = self::send(Requests::get('/users'), $listUsers);
        $csv = self::send(Requests::get('/users')->withHeader('Accept', 'text/csv'), $listUsers);

        self::assertEquals(new PageOfUsers(1), $listUsers->received());
        self::assertSame([200, 'application/json', '{"users":[{"name":"ada","url":"/users/ada"},'
            . '{"name":"alan","url":"/users/alan"}],"page":1,"pages":1}'], self::answer($json));
        self::assertSame(
            [200, 'text/csv; charset=utf-8', "name,url\nada,/users/ada\nalan,/users/alan\n"],
            self::answer($csv),
        );
    }

    public function testThePageAskedForIsReadFromTheQuery(): void
    {
        $listUsers = StandIn::giving(new Listing([], 2, 2));

        self::send(Requests::get('/users?page=2')->withQueryParams(['page' => '2']), $listUsers);

        self::assertEquals(new PageOfUsers(2), $listUsers->received());
    }

    public function testAPageThatIsNoNumberAndATypeThereIsNotAreAnsweredWithoutTheUseCase(): void
    {
        $listUsers = StandIn::giving(new Listing([], 1, 1));

        self::assertSame([422, self::PROBLEM, '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"page":"a page number: 1 or more"}}'], self::answer(
                self::send(Requests::get('/users?page=first')->withQueryParams(['page' => 'first']), $listUsers),
            ));
        self::assertSame([406, self::PROBLEM, '{"title":"Not Acceptable","status":406,'
            . '"detail":"This can be answered in: application/json, text/csv.",'
            . '"available":["application/json","text/csv"]}'], self::answer(
                self::send(Requests::get('/users')->withHeader('Accept', 'application/xml'), $listUsers),
            ));
        $this->expectExceptionMessageIsOrContains('never ran');
        $listUsers->received();
    }

    private static function send(ServerRequestInterface $request, StandIn $listUsers): mixed
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([ListUsers::class => $listUsers])
            ->run(ListUsersEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
