<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\Data\Row;
use Turnout\Demo\Application\ImportUsers\Error\InvalidField;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Presentation\Http\ImportUsers\ImportUsersEndpoint;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * POST /users/import: ada's token, the rows read into an Import, and each answer of the import.
 * The use case is a stand-in, giving what each test says: the endpoint's translation only.
 */
final class ImportUsersEndpointTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    public function testTheRowsAreReadIntoTheImportAndCounted(): void
    {
        $importUsers = StandIn::giving([
            TestUser::of('grace', 'grace@example.com'),
            TestUser::of('linus', 'linus@example.com'),
        ]);

        $answer = self::send(AdaToken::on(Requests::json('/users/import', ['rows' => [
            ['name' => 'grace', 'email' => 'grace@example.com'],
            ['name' => 'linus', 'email' => 'linus@example.com'],
        ]])), $importUsers);

        self::assertEquals(
            new Import([new Row('grace', 'grace@example.com'), new Row('linus', 'linus@example.com')]),
            $importUsers->received(),
        );
        self::assertSame([201, 'application/json', '{"imported":2}'], self::answer($answer));
    }

    public function testEveryInvalidRowIsAnswered422CountedFromOne(): void
    {
        $invalid = new Invalid([
            0 => new InvalidField('name', 'at least 2 characters'),
            2 => new InvalidField('email', 'an email address, with an @'),
        ]);

        $answer = self::send(AdaToken::on(Requests::json('/users/import', ['rows' => []])), StandIn::giving($invalid));

        self::assertSame([422, self::PROBLEM, '{"title":"Invalid rows","status":422,"errors":['
            . '{"row":1,"field":"name","problem":"at least 2 characters"},'
            . '{"row":3,"field":"email","problem":"an email address, with an @"}]}'], self::answer($answer));
    }

    public function testAnEmailTakenIsAnswered409(): void
    {
        $answer = self::send(
            AdaToken::on(Requests::json('/users/import', ['rows' => []])),
            StandIn::giving(UserAlreadyExists::email('ada@example.com')),
        );

        self::assertSame(
            [409, self::PROBLEM, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'],
            self::answer($answer),
        );
    }

    public function testRowsThatAreNotAListAndATokenMissingOrWrongAreAnsweredWithoutTheUseCase(): void
    {
        $importUsers = StandIn::giving([]);

        self::assertSame(
            [422, self::PROBLEM, '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"rows":"The value given does not match `list<array{name?: string, email?: string}>`."}}'],
            self::answer(self::send(AdaToken::on(Requests::json('/users/import', ['rows' => 'grace'])), $importUsers))
        );
        self::assertSame(
            [401, self::PROBLEM, '{"title":"Unauthorized","status":401,"detail":"Sign in, or send a bearer token."}'],
            self::answer(self::send(Requests::json('/users/import', ['rows' => []]), $importUsers)),
        );
        self::assertSame(
            [401, self::PROBLEM, '{"title":"Unauthorized","status":401,"detail":"The token is not valid."}'],
            self::answer(self::send(
                Requests::json('/users/import', ['rows' => []])->withHeader('Authorization', 'Bearer nope'),
                $importUsers,
            )),
        );
        $this->expectExceptionMessageIsOrContains('never ran');
        $importUsers->received();
    }

    private static function send(ServerRequestInterface $request, StandIn $importUsers): mixed
    {
        return AdaToken::container()->get(Pipelines::class)
            ->with([ImportUsers::class => $importUsers])
            ->run(ImportUsersEndpoint::class, $request);
    }

    /** @return array{int, string, string} the status, the content type and the body */
    private static function answer(mixed $answer): array
    {
        $response = Responses::of($answer);

        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()];
    }
}
