<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Presentation\Http\CompareUsers\CompareUsersEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * GET /compare/{first}/{second}: the two names read into a Pair, and each answer.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class CompareUsersEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheComparisonIsAnswered200(): void
    {
        $compareUsers = StandIn::giving(
            new Comparison(TestUser::of('ada', 'ada@example.com'), TestUser::of('alan', 'alan@example.org'), false),
        );

        $answer = self::send(Requests::get('/compare/ada/alan'), $compareUsers);

        self::assertEquals(new Pair('ada', 'alan'), $compareUsers->received());
        self::assertSame(
            [200, 'application/json', '{"first":"ada","second":"alan","sameDomain":false}'],
            self::answer($answer),
        );
    }

    public function testNoSuchUserIsAnswered404(): void
    {
        $answer = self::send(Requests::get('/compare/ada/bob'), StandIn::giving(new UserNotFound('bob')));

        self::assertSame(
            [404, self::PROBLEM, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'],
            self::answer($answer),
        );
    }

    private static function send(ServerRequestInterface $request, StandIn $compareUsers): mixed
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([CompareUsers::class => $compareUsers])
            ->run(CompareUsersEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
