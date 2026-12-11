<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * DELETE /users/{name}: who is signed in and the account named, read into a DeleteAccount, and each answer.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class DeleteUserEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheAccountDeletedIsAnswered204(): void
    {
        $deleteUser = StandIn::giving(AdaToken::user());

        $answer = self::send(AdaToken::on(Requests::to('DELETE', '/users/ada')), $deleteUser);

        self::assertEquals(new DeleteAccount(AdaToken::user(), 'ada'), $deleteUser->received());
        self::assertSame([204, '', ''], self::answer($answer));
    }

    public function testSomeoneElsesAccountIsAnswered403(): void
    {
        $answer = self::send(
            AdaToken::on(Requests::to('DELETE', '/users/alan')),
            StandIn::giving(new NotYourAccount('alan')),
        );

        self::assertSame(
            [403, self::PROBLEM, '{"title":"Forbidden","status":403,"detail":"You can delete your own account only."}'],
            self::answer($answer),
        );
    }

    public function testNoTokenIsAnswered401WithoutTheUseCase(): void
    {
        $deleteUser = StandIn::giving(AdaToken::user());

        self::assertSame(401, Responses::status(self::send(Requests::to('DELETE', '/users/ada'), $deleteUser)));
        $this->expectExceptionMessageIsOrContains('never ran');
        $deleteUser->received();
    }

    private static function send(ServerRequestInterface $request, StandIn $deleteUser): mixed
    {
        return AdaToken::container()->get(Pipelines::class)
            ->with([DeleteUser::class => $deleteUser])
            ->run(DeleteUserEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
