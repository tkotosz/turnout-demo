<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\EndToEnd;

use PDO;
use PHPUnit\Framework\TestCase;
use Turnout\Demo\Tests\TestDatabase;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\Sessions;
use Turnout\Kernel;
use Turnout\Pipeline\Observer;
use Turnout\Testing\Requests;
use Turnout\Trace\Traces;

/**
 * End to end, a few on purpose: the project booted as its front controller boots it (its real
 * container, config/services.php, the database), handed a request; and what only the kernel's
 * edge does (304). Every request the application takes is the port tests' (tests/Ports/Http/).
 */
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

    /** what a valid sign-up sends besides the name and email */
    private const array PASSWORD = [
        'password' => 'correct horse',
        'confirmPassword' => 'correct horse',
        'terms' => 'yes',
    ];


    public function testARequestIsAnsweredThroughTheBootedProject(): void
    {
        $response = self::kernel()->handle(
            Requests::form('/users', ['name' => 'grace', 'email' => 'grace@example.com', ...self::PASSWORD]),
        );

        self::assertSame(
            [201, self::JSON, '{"name":"grace","email":"grace@example.com"}'],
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

    /**
     * The project, its services as `config/services.php` has them (ada and alan known), but for
     * those given; sessions in memory, no runs kept, no spans written.
     *
     * @param array<string, object> $services
     */
    private static function kernel(array $services = []): Kernel
    {
        return Kernel::boot(dirname(__DIR__, 2), [
            Traces::class => null,
            Observer::class => null,
            Sessions::class => new InMemorySessions(),
            PDO::class => TestDatabase::pdo(),
            ...$services,
        ]);
    }
}
