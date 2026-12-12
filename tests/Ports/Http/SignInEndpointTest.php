<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * POST /session: the name and password read, a session started for the user signed in.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class SignInEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testSignedInASessionIsStartedAndItsCookieSet(): void
    {
        $signIn = StandIn::giving(TestUser::of('ada', 'ada@example.com'));

        $answer = self::send(Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine']), $signIn);

        self::assertEquals(new NameAndPassword('ada', 'analytical engine'), $signIn->received());
        self::assertSame([200, 'application/json', '{"name":"ada"}'], self::answer($answer));
        self::assertNotNull(Responses::cookie($answer, 'session'));
    }

    public function testWrongCredentialsAreAnswered401(): void
    {
        $answer = self::send(
            Requests::form('/session', ['name' => 'ada', 'password' => 'difference engine']),
            StandIn::giving(new WrongCredentials()),
        );

        self::assertSame(
            [401, self::PROBLEM, '{"title":"Unauthorized","status":401,"detail":"The name or the password is wrong."}'],
            self::answer($answer),
        );
        self::assertNull(Responses::cookie($answer, 'session'));
    }

    public function testNoPasswordIsAnswered422WithoutTheUseCase(): void
    {
        $signIn = StandIn::giving(TestUser::of('ada', 'ada@example.com'));

        self::assertSame([422, self::PROBLEM, '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"password":"Value *missing* is not a valid non-empty string."}}'], self::answer(
                self::send(Requests::form('/session', ['name' => 'ada']), $signIn),
            ));
        $this->expectExceptionMessageIsOrContains('never ran');
        $signIn->received();
    }

    private static function send(ServerRequestInterface $request, StandIn $signIn): mixed
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([SignIn::class => $signIn])
            ->run(SignInEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
