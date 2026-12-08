<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Lookup\Audit;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Users;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/** Every request the application takes answered as it should be: the project booted, as its front controller boots it, and handed the request. */
final class ApiTest extends TestCase
{
    private const string JSON = 'application/json';
    private const string PROBLEM = 'application/problem+json';

    /** what a valid sign-up sends besides the name and email */
    private const array PASSWORD = ['password' => 'correct horse', 'confirm' => 'correct horse', 'terms' => 'yes'];

    /** @return iterable<string, array{ServerRequestInterface, int, string, string}> */
    public static function requests(): iterable
    {
        $grace = ['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD];

        yield 'a user created from a form' => [self::form('/users', $grace), 201, self::JSON, '{"name":"grace","email":"grace@example.com"}'];
        yield 'a user created from JSON' => [self::json('/users', $grace), 201, self::JSON, '{"name":"grace","email":"grace@example.com"}'];
        yield 'an email already taken' => [self::form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...self::PASSWORD]), 409, self::PROBLEM, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'];
        yield 'every invalid field at once' => [self::form('/users', ['name' => 'x', 'email' => 'nope', 'password' => 'short', 'confirm' => 'other']), 422, self::PROBLEM, '{"title":"Invalid sign-up","status":422,"errors":{"name":"at least 2 characters","email":"an email address, with an @","password":"at least 8 characters","confirm":"the same password, typed again","terms":"accepted"}}'];
        yield 'one invalid field' => [self::form('/users', [...$grace, 'email' => 'nope']), 422, self::PROBLEM, '{"title":"Invalid sign-up","status":422,"errors":{"email":"an email address, with an @"}}'];
        yield 'a body that is not a JSON object' => [self::json('/users', 'grace'), 400, self::PROBLEM, '{"title":"Unreadable request","status":400,"detail":"the body is not a JSON object"}'];
        yield 'a field that is not text' => [self::json('/users', ['name' => ['grace']]), 400, self::PROBLEM, '{"title":"Unreadable request","status":400,"detail":"the field name is not text"}'];

        yield 'users imported' => [self::json('/users/import', ['rows' => [['name' => 'grace', 'email' => 'grace@example.com'], ['name' => 'linus', 'email' => 'linus@example.com']]]), 201, self::JSON, '{"imported":2}'];
        yield 'every invalid row at once' => [self::json('/users/import', ['rows' => [['name' => 'x', 'email' => 'x@example.com'], ['name' => 'grace', 'email' => 'grace@example.com'], ['name' => 'linus', 'email' => 'nope']]]), 422, self::PROBLEM, '{"title":"Invalid rows","status":422,"errors":[{"row":1,"field":"name","problem":"at least 2 characters"},{"row":3,"field":"email","problem":"an email address, with an @"}]}'];
        yield 'an import stopped by an email taken' => [self::json('/users/import', ['rows' => [['name' => 'ada2', 'email' => 'ada@example.com']]]), 409, self::PROBLEM, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'];
        yield 'rows that are not a list' => [self::json('/users/import', ['rows' => 'grace']), 400, self::PROBLEM, '{"title":"Unreadable request","status":400,"detail":"rows is a list of records"}'];

        yield 'every user listed' => [self::get('/users'), 200, self::JSON, '{"users":[{"name":"ada","url":"/users/ada"},{"name":"alan","url":"/users/alan"}]}'];
        yield 'a user found' => [self::get('/users/ada'), 200, self::JSON, '{"name":"ada","email":"ada@example.com"}'];
        yield 'no such user' => [self::get('/users/bob'), 404, self::PROBLEM, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'];
        yield 'two users compared' => [self::get('/compare/ada/alan'), 200, self::JSON, '{"first":"ada","second":"alan","sameDomain":false}'];
        yield 'a comparison with no such second user' => [self::get('/compare/ada/bob'), 404, self::PROBLEM, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'];
        yield 'a comparison stopped by the first user missing' => [self::get('/compare/bob/carl'), 404, self::PROBLEM, '{"title":"No such user","status":404,"detail":"There is no user named bob."}'];

        yield 'a path no route takes' => [self::get('/nowhere'), 404, self::PROBLEM, '{"title":"Not Found","status":404}'];
        yield 'a route with another method' => [new Psr17Factory()->createServerRequest('DELETE', '/users/ada'), 404, self::PROBLEM, '{"title":"Not Found","status":404}'];
    }

    #[DataProvider('requests')]
    public function testEachRequestIsAnswered(ServerRequestInterface $request, int $status, string $type, string $body): void
    {
        $response = self::kernel()->handle($request);

        self::assertSame([$status, $type, $body], [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()]);
    }

    public function testAConflictIsLogged(): void
    {
        $kernel = self::kernel();

        $kernel->handle(self::form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...self::PASSWORD]));

        self::assertSame(['ada@example.com given again, already taken'], $kernel->container()->get(Log::class)->lines);
    }

    public function testAConflictIsAnsweredWhenTheLogIsDown(): void
    {
        $response = self::kernel([Log::class => new Log(working: false)])->handle(self::form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...self::PASSWORD]));

        self::assertSame(409, $response->getStatusCode());
    }

    public function testAStoreThatIsDownIsAnsweredWithA500(): void
    {
        $response = self::kernel([Users::class => new Users(up: false)])->handle(self::form('/users', ['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD]));

        self::assertSame([500, '{"title":"Something broke","status":500}'], [$response->getStatusCode(), (string) $response->getBody()]);
    }

    public function testAListingIsAudited(): void
    {
        $kernel = self::kernel();

        $kernel->handle(self::get('/users'));

        self::assertSame(['2 users listed'], $kernel->container()->get(Audit::class)->notes);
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
            $created = self::fetch("http://$address/users", http_build_query(['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD]));
        } finally {
            proc_terminate($server);
            proc_close($server);
        }

        self::assertSame([200, '{"name":"ada","email":"ada@example.com"}'], $found);
        self::assertSame([201, '{"name":"grace","email":"grace@example.com"}'], $created);
        // every request's run kept, labeled with its route, the pipeline's document beside them
        $runs = new Traces($traces)->runs('Users API');
        $documents = glob("$traces/_pipelines/*.json") ?: [];
        foreach (glob("$traces/*/*.json") ?: [] as $file) {
            Documents::assertValidJson((string) file_get_contents($file));
            unlink($file);
        }
        array_map(rmdir(...), glob("$traces/*", GLOB_ONLYDIR) ?: []);
        rmdir($traces);
        self::assertSame(['POST /users', 'GET /users/{name}'], array_column($runs, 'label'));
        self::assertCount(1, $documents);
    }

    /**
     * The project, its services as `config/services.php` has them (ada and alan known), but for
     * those given; keeping no runs.
     *
     * @param array<string, object> $services
     */
    private static function kernel(array $services = []): Kernel
    {
        return Kernel::boot(dirname(__DIR__), [Traces::class => null, ...$services]);
    }

    private static function get(string $path): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest('GET', $path);
    }

    /** @param array<string, string> $fields */
    private static function form(string $path, array $fields): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest('POST', $path)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withParsedBody($fields);
    }

    private static function json(string $path, mixed $data): ServerRequestInterface
    {
        $factory = new Psr17Factory();

        return $factory->createServerRequest('POST', $path)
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
