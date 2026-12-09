<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use Turnout\Demo\Tests\Stubs;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\Presentation\Http\SignUp\SignUpEndpoint;
use Turnout\Http\Input\InvalidInput;
use Turnout\Pipeline\NotAccepted;

/** The sign-up's endpoint, resolved with stubs, run on requests: what it answers itself, and what it leaves to the application. */
final class SignUpEndpointTest extends TestCase
{
    private const array FIELDS = ['name' => 'grace', 'email' => 'grace@example.com', 'password' => 'correct horse', 'confirmPassword' => 'correct horse', 'terms' => 'yes'];

    public function testAUserIsCreatedAndCanSignInLater(): void
    {
        $container = Stubs::container();

        $response = Stubs::resolve(new SignUpEndpoint()(), $container)(Requests::form('/users', self::FIELDS));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame([201, '{"name":"grace","email":"grace@example.com"}'], [$response->getStatusCode(), (string) $response->getBody()]);
        self::assertTrue($container->get(Passwords::class)->matches('grace', 'correct horse'));
    }

    public function testEveryProblemAtOnce(): void
    {
        $response = Stubs::resolve(new SignUpEndpoint()(), Stubs::container())(Requests::json('/users', ['name' => 'g', 'email' => 'nope']));

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['name', 'email', 'password', 'terms'], array_keys(self::errors($response)), 'the confirmation matches the (empty) password');
    }

    public function testAConflictIsLeftToTheApplication(): void
    {
        $response = Stubs::resolve(new SignUpEndpoint()(), Stubs::container())(Requests::form('/users', [...self::FIELDS, 'email' => 'ada@example.com']));

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $response);
    }

    public function testInputOfTheWrongTypeAndOtherRoutesAreLeftToTheApplicationToo(): void
    {
        $signUp = Stubs::resolve(new SignUpEndpoint()(), Stubs::container());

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
