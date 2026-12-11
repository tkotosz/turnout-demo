<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * POST /users/delete-matching: the prefix read into a DeleteMatching, and each answer. Whether the
 * request confirms the deletion is the application's to answer (ApiTest).
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class DeleteMatchingUsersEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheUsersDeletedAreAnswered200(): void
    {
        $deleteMatchingUsers = StandIn::giving(new DeletedUsers(['ada', 'alan']));

        $answer = self::send(self::deleting('a'), $deleteMatchingUsers);

        self::assertEquals(new DeleteMatching('a'), $deleteMatchingUsers->received());
        self::assertSame([200, 'application/json', '{"deleted":["ada","alan"]}'], self::answer($answer));
    }

    public function testADeletionNotConfirmedIsAnswered428NamingTheUsers(): void
    {
        $answer = self::send(self::deleting('a'), StandIn::giving(new DeletionNotConfirmed(['ada', 'alan'])));

        self::assertSame([428, self::PROBLEM, '{"title":"Confirm the deletion","status":428,'
            . '"detail":"2 users match: send the request again with \\"confirm\\" set to their names.",'
            . '"confirm":["ada","alan"]}'], self::answer($answer));
    }

    public function testNoUserMatchingIsAnswered404(): void
    {
        $answer = self::send(self::deleting('z'), StandIn::giving(new NoMatches('z')));

        self::assertSame(
            [
                404,
                self::PROBLEM,
                '{"title":"No user matches","status":404,"detail":"No user\'s name starts with \\"z\\"."}',
            ],
            self::answer($answer),
        );
    }

    private static function deleting(string $prefix): ServerRequestInterface
    {
        return AdaToken::on(Requests::json('/users/delete-matching', ['prefix' => $prefix]));
    }

    private static function send(ServerRequestInterface $request, StandIn $deleteMatchingUsers): mixed
    {
        return AdaToken::container()->get(Pipelines::class)
            ->with([DeleteMatchingUsers::class => $deleteMatchingUsers])
            ->run(DeleteMatchingUsersEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
