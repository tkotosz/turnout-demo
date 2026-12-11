<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Testing\Requests;

/**
 * The application over HTTP as a whole, what no endpoint answers on its own: a request from
 * another site, a path or a method no route takes, an exception in any step. Each endpoint's own
 * answers are its port test's.
 */
final class ApiTest extends TestCase
{
    private const string PROBLEM = 'application/problem+json';

    /** @return iterable<string, array{ServerRequestInterface, int, string}> */
    public static function requests(): iterable
    {
        yield 'a request from another site' => [
            Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine'])
                ->withHeader('Sec-Fetch-Site', 'cross-site'),
            403,
            '{"title":"Forbidden","status":403,"detail":"A cross-site request may not change anything here."}',
        ];
        yield 'a path no route takes' => [Requests::get('/nowhere'), 404, '{"title":"Not Found","status":404}'];
        yield 'a route with another method' => [
            Requests::to('PUT', '/users/ada'),
            405,
            '{"title":"Method Not Allowed","status":405}',
        ];
    }

    #[DataProvider('requests')]
    public function testWhatNoEndpointTakesIsAnsweredByTheApplication(
        ServerRequestInterface $request,
        int $status,
        string $body,
    ): void {
        $response = TestContainer::kernel()->handle($request);

        self::assertSame(
            [$status, self::PROBLEM, $body],
            [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()],
        );
    }

    public function testAStoreThatIsDownIsAnswered500(): void
    {
        $kernel = TestContainer::kernel([Users::class => new InMemoryUsers(up: false)]);

        $response = $kernel->handle(Requests::get('/users/ada'));

        self::assertSame(
            [500, '{"title":"Something broke","status":500}'],
            [$response->getStatusCode(), (string) $response->getBody()],
        );
    }
}
