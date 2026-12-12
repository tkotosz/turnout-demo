<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Domain\Tokens;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\ConfirmationToken;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * POST /users/delete-matching: the prefix read into a DeleteMatching, and each answer, the use case
 * a stand-in giving what each test says. The endpoint also answers the question the use case asks
 * from the request (the token it sent back): that is tested with the real use case, which asks it.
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
        $answer = self::send(self::deleting('a'), StandIn::giving(
            new DeletionNotConfirmed(['ada', 'alan'], TestUser::ids('ada', 'alan')),
        ));

        self::assertSame(
            [428, self::PROBLEM, '{"title":"Confirm the deletion","status":428,'
                . '"detail":"2 users match: send the request again with \\"confirm\\" set to the token given.",'
                . '"users":["ada","alan"],"confirm":"' . ConfirmationToken::of(TestUser::ids('ada', 'alan')) . '"}'],
            self::answer($answer),
        );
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

    public function testTheQuestionIsAnsweredByTheTokenTheRequestSendsBack(): void
    {
        $container = TestContainer::create([
            Users::class => new InMemoryUsers([AdaToken::user(), TestUser::of('alan', 'alan@example.org')]),
            Tokens::class => new FixedTokens(['t-ada' => TestUser::id('ada')->asString()]),
        ]);
        $delete = $container->get(Pipelines::class)->resolve(DeleteMatchingUsersEndpoint::class);
        $token = ConfirmationToken::of(TestUser::ids('ada', 'alan'));

        $other = $delete(self::deleting('a', ConfirmationToken::of(TestUser::ids('ada'))));
        $byName = $delete(self::deleting('a', ConfirmationToken::of(['ada', 'alan'])));
        $malformed = $delete(
            AdaToken::on(Requests::json('/users/delete-matching', ['prefix' => 'a', 'confirm' => ['ada']])),
        );
        $confirmed = $delete(self::deleting('a', $token));

        self::assertSame(428, Responses::status($other), 'the token of other users');
        self::assertSame(428, Responses::status($byName), 'the names alone: users of those names made again differ');
        self::assertSame(422, Responses::status($malformed), 'confirm read with the rest of the input');
        self::assertSame([200, 'application/json', '{"deleted":["ada","alan"]}'], self::answer($confirmed));
        self::assertSame([], $container->get(Users::class)->all());
    }

    private static function deleting(string $prefix, ?string $confirm = null): ServerRequestInterface
    {
        $body = $confirm === null ? ['prefix' => $prefix] : ['prefix' => $prefix, 'confirm' => $confirm];

        return AdaToken::on(Requests::json('/users/delete-matching', $body));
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
