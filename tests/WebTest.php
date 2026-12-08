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
use Turnout\Trace\Traces;

/** The application on the web: PSR-7 requests answered, as a server sends them. */
final class WebTest extends TestCase
{
    private const string TEXT = 'text/plain; charset=utf-8';
    private const string PROBLEM = 'application/problem+json';

    /** @return iterable<string, array{ServerRequestInterface, int, string, string}> */
    public static function requests(): iterable
    {
        $factory = new Psr17Factory();
        $password = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];
        yield 'a form creating a user' => [$factory->createServerRequest('POST', '/users')->withParsedBody(['name' => 'grace', 'email' => 'grace@example.com', ...$password]), 201, 'created grace', self::TEXT];
        yield 'JSON creating a user' => [self::json('POST', '/users', ['name' => 'grace', 'email' => 'grace@example.com', ...$password]), 201, 'created grace', self::TEXT];
        yield 'an email already taken' => [$factory->createServerRequest('POST', '/users')->withParsedBody(['name' => 'ada2', 'email' => 'ada@example.com', ...$password]), 409, 'ada@example.com is taken', self::TEXT];
        yield 'a user found' => [$factory->createServerRequest('GET', '/users/ada'), 200, 'ada <ada@example.com>', self::TEXT];
        yield 'an import, its rows in JSON' => [self::json('POST', '/users/import', ['rows' => [['name' => 'grace', 'email' => 'grace@example.com'], ['name' => 'linus', 'email' => 'linus@example.com']]]), 201, 'imported 2 users', self::TEXT];
        yield 'a request the API does not take' => [$factory->createServerRequest('GET', '/nowhere'), 404, '{"title":"Not Found","status":404}', self::PROBLEM];
        yield 'a route of the API with another method' => [$factory->createServerRequest('DELETE', '/users/ada'), 404, '{"title":"Not Found","status":404}', self::PROBLEM];
        yield 'a body that is not a JSON object' => [self::json('POST', '/users', 'grace'), 400, '{"title":"Unreadable request","status":400,"detail":"the body is not a JSON object"}', self::PROBLEM];
        yield 'a field that is not text' => [self::json('POST', '/users', ['name' => ['grace']]), 400, '{"title":"Unreadable request","status":400,"detail":"the field name is not text"}', self::PROBLEM];
    }

    #[DataProvider('requests')]
    public function testEachRequestIsAnswered(ServerRequestInterface $request, int $status, string $body, string $type): void
    {
        $factory = new Psr17Factory();
        $users = new Users(['ada' => new User('ada', 'ada@example.com'), 'alan' => new User('alan', 'alan@example.org')]);
        $response = new Handler(Web::pipeline($users, new Respond($factory, $factory)))->handle($request);

        self::assertSame([$status, $body, $type], [$response->getStatusCode(), (string) $response->getBody(), $response->getHeaderLine('Content-Type')]);
    }

    public function testTheFrontControllerServesItAsAWebApplication(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $traces = sys_get_temp_dir() . '/turnout-demo-traces-' . bin2hex(random_bytes(4));
        $server = proc_open([PHP_BINARY, '-S', $address, '-t', dirname(__DIR__) . '/public'], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes, null, ['TURNOUT_TRACES' => $traces] + getenv());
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
        // every request's run kept, labeled with its route, the pipeline's document beside them
        $runs = new Traces($traces)->runs('Web');
        $documents = glob("$traces/_pipelines/*.json") ?: [];
        foreach ([...glob("$traces/*/*.json") ?: []] as $file) {
            Documents::assertValidJson((string) file_get_contents($file));
            unlink($file);
        }
        array_map(rmdir(...), glob("$traces/*", GLOB_ONLYDIR) ?: []);
        rmdir($traces);
        self::assertSame(['POST /users', 'GET /users/{name}'], array_column($runs, 'label'));
        self::assertCount(1, $documents);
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
