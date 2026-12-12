<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Application\GetUser\ReadModel\UserProfile;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Presentation\Http\GetUser\GetUserEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * GET /users/{name}: the name read into a UserByName, and each answer.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class GetUserEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheUserFoundIsAnswered200(): void
    {
        $getUser = StandIn::giving(new UserProfile('ada', 'ada@example.com'));

        $answer = self::send(Requests::get('/users/ada'), $getUser);

        self::assertEquals(new UserByName('ada'), $getUser->received());
        self::assertSame([200, 'application/json', '{"name":"ada","email":"ada@example.com"}'], self::answer($answer));
    }

    public function testNoSuchUserIsAnswered404(): void
    {
        $answer = self::send(Requests::get('/users/bob'), StandIn::giving(new UserNotFound('bob')));

        self::assertSame(
            [404, self::PROBLEM, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'],
            self::answer($answer),
        );
    }

    private static function send(ServerRequestInterface $request, StandIn $getUser): mixed
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([GetUser::class => $getUser])
            ->run(GetUserEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
