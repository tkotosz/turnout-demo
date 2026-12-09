<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\UseCase;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\SignUp\SignUp;
use Turnout\Http\Input\InvalidInput;
use Turnout\Pipeline\NotAccepted;

/** The sign-up's pipeline, resolved with stubs, run on requests: what it answers itself, and what it leaves to the application. */
final class SignUpTest extends TestCase
{
    private const array FIELDS = ['name' => 'grace', 'email' => 'grace@example.com', 'password' => 'correct horse', 'confirmPassword' => 'correct horse', 'terms' => 'yes'];

    public function testAUserIsCreatedAndCanSignInLater(): void
    {
        $container = Stubs::container();

        $response = Stubs::resolve(new SignUp()(), $container)(Requests::form('/users', self::FIELDS));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame([201, '{"name":"grace","email":"grace@example.com"}'], [$response->getStatusCode(), (string) $response->getBody()]);
        self::assertTrue($container->get(Passwords::class)->matches('grace', 'correct horse'));
    }

    public function testEveryProblemAtOnce(): void
    {
        $response = Stubs::resolve(new SignUp()(), Stubs::container())(Requests::json('/users', ['name' => 'g', 'email' => 'nope']));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['name', 'email', 'password', 'terms'], array_keys(self::errors($response)), 'the confirmation matches the (empty) password');
    }

    public function testAConflictIsLoggedAndAnswered(): void
    {
        $container = Stubs::container([Log::class => $log = new InMemoryLog()]);

        $response = Stubs::resolve(new SignUp()(), $container)(Requests::form('/users', [...self::FIELDS, 'email' => 'ada@example.com']));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame(409, $response->getStatusCode());
        self::assertSame(['ada@example.com given again, already taken'], $log->lines);
    }

    public function testInputOfTheWrongTypeAndOtherRoutesAreLeftToTheApplication(): void
    {
        $signUp = Stubs::resolve(new SignUp()(), Stubs::container());

        self::assertInstanceOf(InvalidInput::class, $signUp(Requests::json('/users', ['name' => ['grace']])));
        self::assertInstanceOf(NotAccepted::class, $signUp(Requests::get('/users')));
    }

    /** @return array<string, mixed> */
    private static function errors(ResponseInterface $response): array
    {
        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertIsArray($body['errors']);

        /** @var array<string, mixed> */
        return $body['errors'];
    }
}
