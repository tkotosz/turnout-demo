<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestDatabase;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Kernel;
use Turnout\Testing\Requests;
use Turnout\Trace\Traces;

/** Every request the application takes answered as it should be: the project booted, as its front controller boots it, and handed the request. */
final class ApiTest extends TestCase
{
    protected function setUp(): void
    {
        TestDatabase::begin();
    }

    protected function tearDown(): void
    {
        TestDatabase::rollBack();
    }

    private const string JSON = 'application/json';
    private const string PROBLEM = 'application/problem+json';

    /** what a valid sign-up sends besides the name and email */
    private const array PASSWORD = [
        'password' => 'correct horse',
        'confirmPassword' => 'correct horse',
        'terms' => 'yes',
    ];

    /** alan's API token, as config/services.php has it */
    private const string TOKEN = 'Bearer demo-token-alan';

    /** @return iterable<string, array{ServerRequestInterface, int, string, string}> */
    public static function requests(): iterable
    {
        $grace = ['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD];
        $import = static fn (mixed $data): ServerRequestInterface => Requests::json('/users/import', $data)
            ->withHeader('Authorization', self::TOKEN);

        yield 'a user created from a form' => [
            Requests::form('/users', $grace),
            201,
            self::JSON,
            '{"name":"grace","email":"grace@example.com"}',
        ];
        yield 'a user created from JSON' => [
            Requests::json('/users', $grace),
            201,
            self::JSON,
            '{"name":"grace","email":"grace@example.com"}',
        ];
        yield 'an email already taken' => [
            Requests::form('/users', [...$grace, 'name' => 'ada2', 'email' => 'ada@example.com']),
            409,
            self::PROBLEM,
            '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}',
        ];
        yield 'every invalid field at once' => [
            Requests::form('/users', [
                'name' => 'x',
                'email' => 'nope',
                'password' => 'short',
                'confirmPassword' => 'other',
            ]),
            422,
            self::PROBLEM,
            '{"title":"Invalid sign-up","status":422,"errors":{'
            . '"name":"at least 2 characters",'
            . '"email":"an email address, with an @",'
            . '"password":"at least 8 characters",'
            . '"confirmPassword":"the same password, typed again",'
            . '"terms":"accepted"}}',
        ];
        yield 'a body that is not a JSON object' => [
            Requests::json('/users', 'grace'),
            400,
            self::PROBLEM,
            '{"title":"Bad Request","status":400,"detail":"the body is JSON, but not an object"}',
        ];
        yield 'a field that is not text' => [
            Requests::json('/users', ['name' => ['grace']]),
            422,
            self::PROBLEM,
            '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"name":"The value given is not a valid string."}}',
        ];

        yield 'users imported' => [
            $import(['rows' => [
                ['name' => 'grace', 'email' => 'grace@example.com'],
                ['name' => 'linus', 'email' => 'linus@example.com'],
            ]]),
            201,
            self::JSON,
            '{"imported":2}',
        ];
        yield 'every invalid row at once' => [
            $import(['rows' => [
                ['name' => 'x', 'email' => 'x@example.com'],
                ['name' => 'grace', 'email' => 'grace@example.com'],
                ['name' => 'linus', 'email' => 'nope'],
            ]]),
            422,
            self::PROBLEM,
            '{"title":"Invalid rows","status":422,"errors":['
            . '{"row":1,"field":"name","problem":"at least 2 characters"},'
            . '{"row":3,"field":"email","problem":"an email address, with an @"}]}',
        ];
        yield 'an import stopped by an email taken' => [
            $import(['rows' => [['name' => 'ada2', 'email' => 'ada@example.com']]]),
            409,
            self::PROBLEM,
            '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}',
        ];
        yield 'rows that are not a list' => [
            $import(['rows' => 'grace']),
            422,
            self::PROBLEM,
            '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"rows":"The value given does not match `list<array{name?: string, email?: string}>`."}}',
        ];
        yield 'an import with no token' => [
            Requests::json('/users/import', ['rows' => []]),
            401,
            self::PROBLEM,
            '{"title":"Unauthorized","status":401,"detail":"Sign in, or send a bearer token."}',
        ];
        yield 'an import with a wrong token' => [
            Requests::json('/users/import', ['rows' => []])->withHeader('Authorization', 'Bearer nope'),
            401,
            self::PROBLEM,
            '{"title":"Unauthorized","status":401,"detail":"The token is not valid."}',
        ];

        yield 'every user listed' => [
            Requests::get('/users'),
            200,
            self::JSON,
            '{"users":[{"name":"ada","url":"/users/ada"},{"name":"alan","url":"/users/alan"}],"page":1,"pages":1}',
        ];
        yield 'a page that is no number' => [
            Requests::get('/users?page=first')->withQueryParams(['page' => 'first']),
            422,
            self::PROBLEM,
            '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"page":"a page number: 1 or more"}}',
        ];
        yield 'every user listed as CSV' => [
            Requests::get('/users')->withHeader('Accept', 'text/csv'),
            200,
            'text/csv; charset=utf-8',
            "name,url\nada,/users/ada\nalan,/users/alan\n",
        ];
        yield 'a listing in a type there is not' => [
            Requests::get('/users')->withHeader('Accept', 'application/xml'),
            406,
            self::PROBLEM,
            '{"title":"Not Acceptable","status":406,"detail":"This can be answered in: application/json, text/csv.",'
            . '"available":["application/json","text/csv"]}',
        ];
        yield 'a user found' => [
            Requests::get('/users/ada'),
            200,
            self::JSON,
            '{"name":"ada","email":"ada@example.com"}',
        ];
        yield 'no such user' => [
            Requests::get('/users/bob'),
            404,
            self::PROBLEM,
            '{"title":"No such user","status":404,"detail":"There is no user named bob."}',
        ];
        yield 'two users compared' => [
            Requests::get('/compare/ada/alan'),
            200,
            self::JSON,
            '{"first":"ada","second":"alan","sameDomain":false}',
        ];
        yield 'a comparison with no such second user' => [
            Requests::get('/compare/ada/bob'),
            404,
            self::PROBLEM,
            '{"title":"No such user","status":404,"detail":"There is no user named bob."}',
        ];

        yield 'a user deleting their own account' => [
            Requests::to('DELETE', '/users/alan')->withHeader('Authorization', self::TOKEN),
            204,
            '',
            '',
        ];
        yield 'a user deleting another' => [
            Requests::to('DELETE', '/users/ada')->withHeader('Authorization', self::TOKEN),
            403,
            self::PROBLEM,
            '{"title":"Forbidden","status":403,"detail":"You can delete your own account only."}',
        ];
        yield 'a sign-in' => [
            Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine']),
            200,
            self::JSON,
            '{"name":"ada"}',
        ];
        yield 'a sign-in with a wrong password' => [
            Requests::form('/session', ['name' => 'ada', 'password' => 'difference engine']),
            401,
            self::PROBLEM,
            '{"title":"Unauthorized","status":401,"detail":"The name or the password is wrong."}',
        ];
        yield 'a sign-in with no password' => [
            Requests::form('/session', ['name' => 'ada']),
            422,
            self::PROBLEM,
            '{"title":"Unprocessable Content","status":422,'
            . '"detail":"The request is not what it should be: see errors, by field.",'
            . '"errors":{"password":"Value *missing* is not a valid non-empty string."}}',
        ];
        yield 'a request from another site' => [
            Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine'])
                ->withHeader('Sec-Fetch-Site', 'cross-site'),
            403,
            self::PROBLEM,
            '{"title":"Forbidden","status":403,"detail":"A cross-site request may not change anything here."}',
        ];

        yield 'a path no route takes' => [
            Requests::get('/nowhere'),
            404,
            self::PROBLEM,
            '{"title":"Not Found","status":404}',
        ];
        yield 'a route with another method' => [
            Requests::to('PUT', '/users/ada'),
            405,
            self::PROBLEM,
            '{"title":"Method Not Allowed","status":405}',
        ];
        yield 'no route at all' => [
            Requests::get('/nowhere'),
            404,
            self::PROBLEM,
            '{"title":"Not Found","status":404}',
        ];
    }

    #[DataProvider('requests')]
    public function testEachRequestIsAnswered(
        ServerRequestInterface $request,
        int $status,
        string $type,
        string $body,
    ): void {
        $response = self::kernel()->handle($request);

        self::assertSame(
            [$status, $type, $body],
            [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), (string) $response->getBody()],
        );
    }

    public function testAUserTheClientHasAlreadyIs304(): void
    {
        $kernel = self::kernel();
        $first = $kernel->handle(Requests::get('/users/ada'));
        $again = $kernel->handle(
            Requests::get('/users/ada')->withHeader('If-None-Match', $first->getHeaderLine('ETag')),
        );

        self::assertSame([200, 'private, no-cache'], [$first->getStatusCode(), $first->getHeaderLine('Cache-Control')]);
        self::assertSame([304, ''], [$again->getStatusCode(), (string) $again->getBody()]);
    }

    public function testMatchingUsersAreDeletedOnceTheSecondRequestConfirmsThem(): void
    {
        $kernel = self::kernel();
        $ask = Requests::json('/users/delete-matching', ['prefix' => 'a'])->withHeader('Authorization', self::TOKEN);
        $confirm = Requests::json('/users/delete-matching', ['prefix' => 'a', 'confirm' => ['ada', 'alan']])
            ->withHeader('Authorization', self::TOKEN);

        $asked = $kernel->handle($ask);
        self::assertSame(428, $asked->getStatusCode());
        self::assertStringEndsWith(',"confirm":["ada","alan"]}', (string) $asked->getBody());
        $deleted = $kernel->handle($confirm);
        self::assertSame(
            [200, '{"deleted":["ada","alan"]}'],
            [$deleted->getStatusCode(), (string) $deleted->getBody()],
        );
        self::assertSame(
            401,
            $kernel->handle($confirm)->getStatusCode(),
            'alan, whose token it is, deleted himself too: it signs nobody in',
        );
    }

    public function testABrowserSignsInAndOutWithItsCookie(): void
    {
        $kernel = self::kernel();

        $signIn = $kernel->handle(
            Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine'])
                ->withHeader('Sec-Fetch-Site', 'same-origin'),
        );
        $cookie = explode(';', $signIn->getHeaderLine('Set-Cookie'))[0];
        $deleteAlan = $kernel->handle(Requests::to('DELETE', '/users/alan')->withHeader('Cookie', $cookie));
        $signOut = $kernel->handle(
            Requests::to('DELETE', '/session')
                ->withHeader('Cookie', $cookie)
                ->withHeader('Sec-Fetch-Site', 'same-origin'),
        );
        $again = $kernel->handle(Requests::to('DELETE', '/session')->withHeader('Cookie', $cookie));

        self::assertStringStartsWith('session=', $cookie);
        self::assertSame(403, $deleteAlan->getStatusCode(), 'signed in as ada');
        self::assertSame(
            [204, 'session=; Max-Age=0; Path=/; HttpOnly; Secure; SameSite=Lax'],
            [$signOut->getStatusCode(), $signOut->getHeaderLine('Set-Cookie')],
        );
        self::assertSame(
            [401, '{"title":"Unauthorized","status":401,"detail":"The session has ended: sign in again."}'],
            [$again->getStatusCode(), (string) $again->getBody()],
        );
    }

    public function testAConflictIsLogged(): void
    {
        $kernel = self::kernel([Log::class => $log = new InMemoryLog()]);

        $kernel->handle(Requests::form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...self::PASSWORD]));

        self::assertSame(['ada@example.com given again, already taken'], $log->lines);
    }

    public function testAConflictIsAnsweredWhenTheLogIsDown(): void
    {
        $response = self::kernel([Log::class => new InMemoryLog(working: false)])->handle(
            Requests::form('/users', ['name' => 'ada2', 'email' => 'ada@example.com', ...self::PASSWORD]),
        );

        self::assertSame(409, $response->getStatusCode());
    }

    public function testAStoreThatIsDownIsAnsweredWithA500(): void
    {
        $response = self::kernel([Users::class => new InMemoryUsers(up: false)])->handle(
            Requests::form('/users', ['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD]),
        );

        self::assertSame(
            [500, '{"title":"Something broke","status":500}'],
            [$response->getStatusCode(), (string) $response->getBody()],
        );
    }

    /**
     * The project, its services as `config/services.php` has them (ada and alan known), but for
     * those given; sessions in memory, no runs kept.
     *
     * @param array<string, object> $services
     */
    private static function kernel(array $services = []): Kernel
    {
        return Kernel::boot(dirname(__DIR__, 2), [
            Traces::class => null,
            Sessions::class => new InMemorySessions(),
            \PDO::class => TestDatabase::pdo(),
            ...$services,
        ]);
    }
}
