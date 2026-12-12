<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Presentation\Http\SignUp\SignUpEndpoint;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Invalid;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * POST /users: a form or JSON read into a NewUser, and each answer of the sign-up.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class SignUpEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    private const array FIELDS = [
        'name' => 'grace',
        'email' => 'grace@example.com',
        'password' => 'correct horse',
        'confirmPassword' => 'correct horse',
        'terms' => 'yes',
    ];

    public function testAFormAndJsonAreReadAlikeAndTheUserMadeIsAnswered201(): void
    {
        foreach ([Requests::form('/users', self::FIELDS), Requests::json('/users', self::FIELDS)] as $request) {
            $signUp = StandIn::giving(TestUser::of('grace', 'grace@example.com'));

            $answer = self::send($request, $signUp);

            self::assertEquals(
                new NewUser('grace', 'grace@example.com', 'correct horse', 'correct horse', 'yes'),
                $signUp->received(),
            );
            self::assertSame(
                [201, 'application/json', '{"name":"grace","email":"grace@example.com"}'],
                self::answer($answer),
            );
        }
    }

    public function testEveryProblemIsAnswered422ByField(): void
    {
        $problems = new Invalid([
            'name' => new InvalidValue('at least 2 characters'),
            'email' => new InvalidValue('an email address, with an @'),
        ]);

        $answer = self::send(Requests::form('/users', self::FIELDS), StandIn::giving($problems));

        self::assertSame([422, self::PROBLEM, '{"title":"Invalid sign-up","status":422,"errors":{'
            . '"name":"at least 2 characters","email":"an email address, with an @"}}'], self::answer($answer));
    }

    public function testAnEmailTakenIsAnswered409(): void
    {
        $answer = self::send(
            Requests::form('/users', self::FIELDS),
            StandIn::giving(UserAlreadyExists::email('ada@example.com')),
        );

        self::assertSame(
            [409, self::PROBLEM, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'],
            self::answer($answer),
        );
    }

    public function testARequestThatIsNotOneIsAnsweredWithoutTheUseCase(): void
    {
        $signUp = StandIn::giving(TestUser::of('grace', 'grace@example.com'));

        self::assertSame(
            [400, self::PROBLEM, '{"title":"Bad Request","status":400,"detail":"the body is JSON, but not an object"}'],
            self::answer(self::send(Requests::json('/users', 'grace'), $signUp)),
        );
        self::assertSame([422, self::PROBLEM, '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"name":"The value given is not a valid string."}}'], self::answer(
                self::send(Requests::json('/users', ['name' => ['grace']]), $signUp),
            ));
        self::assertInstanceOf(NotAccepted::class, self::send(Requests::get('/users'), $signUp));
        $this->expectExceptionMessageIsOrContains('never ran');
        $signUp->received();
    }

    private static function send(ServerRequestInterface $request, StandIn $signUp): mixed
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([SignUp::class => $signUp])
            ->run(SignUpEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
