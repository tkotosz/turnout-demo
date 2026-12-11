<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Presentation\Http\ImportUsers\ImportUsersEndpoint;
use Turnout\Demo\Tests\Stubs;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/** The import's endpoint, resolved with stubs: signed in by a token, the rows read, imported, answered. */
final class ImportUsersEndpointTest extends TestCase
{
    public function testTheRowsAreImported(): void
    {
        $container = Stubs::container();

        $response = Stubs::resolve(new ImportUsersEndpoint()(), $container)(
            self::import([['name' => 'grace', 'email' => 'grace@example.com']]),
        );

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame([201, '{"imported":1}'], [$response->getStatusCode(), (string) $response->getBody()]);
        self::assertCount(3, $container->get(Users::class)->all());
    }

    public function testEveryInvalidRowAtOnce(): void
    {
        $response = Stubs::resolve(new ImportUsersEndpoint()(), Stubs::container())(self::import([
            ['name' => 'x'],
            ['name' => 'grace', 'email' => 'grace@example.com'],
            ['name' => 'linus', 'email' => 'nope'],
        ]));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame(
            '{"title":"Invalid rows","status":422,"errors":['
            . '{"row":1,"field":"name","problem":"at least 2 characters"},'
            . '{"row":3,"field":"email","problem":"an email address, with an @"}]}',
            (string) $response->getBody(),
        );
    }

    public function testNoTokenOrRowsThatAreNotAListAnsweredHere(): void
    {
        $import = Stubs::resolve(new ImportUsersEndpoint()(), Stubs::container());

        self::assertSame(401, Responses::status($import(Requests::json('/users/import', ['rows' => []]))));
        self::assertSame(422, Responses::status(
            $import(Requests::json('/users/import', ['rows' => 'grace'])->withHeader('Authorization', 'Bearer t-ada')),
        ));
    }

    /** @param list<array<string, string>> $rows */
    private static function import(array $rows): \Psr\Http\Message\ServerRequestInterface
    {
        return Requests::json('/users/import', ['rows' => $rows])->withHeader('Authorization', 'Bearer t-ada');
    }
}
