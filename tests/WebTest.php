<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Demo\Web\Web;
use Turnout\Http\Handler;
use Turnout\Http\Respond;

/** The application on the web: PSR-7 requests answered, as a server sends them. */
final class WebTest extends TestCase
{
    /** @return iterable<string, array{ServerRequestInterface, int, string}> */
    public static function requests(): iterable
    {
        $factory = new Psr17Factory();
        $password = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];
        yield 'a form creating a user' => [$factory->createServerRequest('POST', '/users')->withParsedBody(['name' => 'grace', 'email' => 'grace@example.com', ...$password]), 201, 'created grace'];
        yield 'JSON creating a user' => [self::json('POST', '/users', ['name' => 'grace', 'email' => 'grace@example.com', ...$password]), 201, 'created grace'];
        yield 'an email already taken' => [$factory->createServerRequest('POST', '/users')->withParsedBody(['name' => 'ada2', 'email' => 'ada@example.com', ...$password]), 409, 'ada@example.com is taken'];
        yield 'a user found' => [$factory->createServerRequest('GET', '/users/ada'), 200, 'ada <ada@example.com>'];
        yield 'an import, its rows in JSON' => [self::json('POST', '/users/import', ['rows' => [['name' => 'grace', 'email' => 'grace@example.com'], ['name' => 'linus', 'email' => 'linus@example.com']]]), 201, 'imported 2 users'];
        yield 'no such page' => [$factory->createServerRequest('GET', '/nowhere'), 404, 'no such page'];
        yield 'a body that is not a JSON object' => [self::json('POST', '/users', 'grace'), 400, 'the body is not a JSON object'];
        yield 'a field that is not text' => [self::json('POST', '/users', ['name' => ['grace']]), 400, 'the field name is not text'];
    }

    #[DataProvider('requests')]
    public function testEachRequestIsAnswered(ServerRequestInterface $request, int $status, string $body): void
    {
        $factory = new Psr17Factory();
        $users = new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]);
        $response = new Handler(Web::pipeline($users, new Respond($factory, $factory)))->handle($request);

        self::assertSame([$status, $body, 'text/plain; charset=utf-8'], [$response->getStatusCode(), (string) $response->getBody(), $response->getHeaderLine('Content-Type')]);
    }

    public function testTheFrontControllerServesItAsAWebApplication(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $server = proc_open([PHP_BINARY, '-S', $address, '-t', dirname(__DIR__) . '/public'], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes);
        self::assertIsResource($server);
        try {
            $found = self::fetch("http://$address/users/ada");
            $created = self::fetch("http://$address/users", http_build_query(['name' => 'grace', 'email' => 'grace@example.com', 'password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes']));
        } finally {
            proc_terminate($server);
            proc_close($server);
        }

        self::assertSame([200, 'ada <ada@example.com>'], $found);
        self::assertSame([201, 'created grace'], $created);
    }

    /** @param array<mixed>|string $data */
    private static function json(string $method, string $path, array|string $data): ServerRequestInterface
    {
        $factory = new Psr17Factory();

        return $factory->createServerRequest($method, $path)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(json_encode($data, JSON_THROW_ON_ERROR)));
    }

    /**
     * A GET, or with a form, a POST; its status and body, once the server answers.
     *
     * @return array{int, string}
     */
    private static function fetch(string $url, ?string $form = null): array
    {
        $options = ['http' => ['ignore_errors' => true] + ($form === null ? [] : ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => $form])];
        for ($tries = 0; $tries < 50; $tries++) {
            $body = @file_get_contents($url, false, stream_context_create($options));
            if ($body !== false) {
                preg_match('/^HTTP\/\S+ (\d+)/', http_get_last_response_headers()[0] ?? '', $status);

                return [(int) ($status[1] ?? 0), $body];
            }
            usleep(100_000);
        }
        self::fail("nothing answered at $url");
    }
}
