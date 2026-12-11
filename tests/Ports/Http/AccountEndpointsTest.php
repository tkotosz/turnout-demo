<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\ConfirmationToken;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Demo\Tests\Stubs;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/** Signing in, out, and deleting one's account: the endpoints resolved with stubs, the session's cookie carried along. */
final class AccountEndpointsTest extends TestCase
{
    public function testSignInThenOut(): void
    {
        $container = Stubs::container();

        $signedIn = Stubs::resolve(new SignInEndpoint()(), $container)(
            Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine']),
        );
        self::assertInstanceOf(ResponseInterface::class, $signedIn);
        $cookie = explode(';', $signedIn->getHeaderLine('Set-Cookie'))[0];
        $signOut = Stubs::resolve(new SignOutEndpoint()(), $container);
        $signedOut = $signOut(Requests::to('DELETE', '/session')->withHeader('Cookie', $cookie));

        self::assertSame([200, '{"name":"ada"}'], [$signedIn->getStatusCode(), (string) $signedIn->getBody()]);
        self::assertInstanceOf(ResponseInterface::class, $signedOut);
        self::assertSame(204, $signedOut->getStatusCode());
        self::assertSame(
            401,
            Responses::status($signOut(Requests::to('DELETE', '/session')->withHeader('Cookie', $cookie))),
            'the session has ended',
        );
    }

    public function testAWrongPasswordIsAnswered401(): void
    {
        self::assertSame(401, Responses::status(
            Stubs::resolve(new SignInEndpoint()(), Stubs::container())(
                Requests::form('/session', ['name' => 'ada', 'password' => 'nope']),
            ),
        ));
    }

    public function testMatchingUsersDeletedOnceTheRequestConfirmsExactlyThem(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteMatchingUsersEndpoint()(), $container);
        $request = static fn (array $body): ServerRequestInterface => Requests::json('/users/delete-matching', $body)
            ->withHeader('Authorization', 'Bearer t-ada');

        $asked = $delete($request(['prefix' => 'a']));
        self::assertInstanceOf(ResponseInterface::class, $asked);
        $token = ConfirmationToken::of(['ada', 'alan']);
        self::assertSame([
            428,
            '{"title":"Confirm the deletion","status":428,'
            . '"detail":"2 users match: send the request again with \\"confirm\\" set to the token given.",'
            . '"users":["ada","alan"],"confirm":"' . $token . '"}',
        ], [$asked->getStatusCode(), (string) $asked->getBody()]);

        $other = $delete($request(['prefix' => 'a', 'confirm' => ConfirmationToken::of(['ada'])]));
        self::assertSame(428, Responses::status($other), 'the token of other users');
        $malformed = $delete($request(['prefix' => 'a', 'confirm' => ['ada', 'alan']]));
        self::assertSame(422, Responses::status($malformed), 'confirm read with the rest of the input');
        self::assertCount(2, $container->get(Users::class)->all(), 'nothing deleted yet');

        $deleted = $delete($request(['prefix' => 'a', 'confirm' => $token]));
        self::assertInstanceOf(ResponseInterface::class, $deleted);
        self::assertSame(
            [200, '{"deleted":["ada","alan"]}'],
            [$deleted->getStatusCode(), (string) $deleted->getBody()],
        );
        self::assertSame([], $container->get(Users::class)->all());
    }

    public function testADeletionIsAskedAgainWhenTheUsersMatchingChangedSinceTheyWereShown(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteMatchingUsersEndpoint()(), $container);
        $request = static fn (array $body): ServerRequestInterface => Requests::json('/users/delete-matching', $body)
            ->withHeader('Authorization', 'Bearer t-ada');
        $shown = ConfirmationToken::of(['ada']);   // a 428 showed ada alone; alan has joined since

        $again = $delete($request(['prefix' => 'a', 'confirm' => $shown]));

        self::assertInstanceOf(ResponseInterface::class, $again);
        self::assertSame(428, $again->getStatusCode());
        self::assertStringContainsString('"users":["ada","alan"]', (string) $again->getBody());
        self::assertCount(2, $container->get(Users::class)->all());
    }

    public function testAUserDeletesTheirOwnAccountOnly(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteUserEndpoint()(), $container);

        $other = $delete(Requests::to('DELETE', '/users/alan')->withHeader('Authorization', 'Bearer t-ada'));
        $own = $delete(Requests::to('DELETE', '/users/ada')->withHeader('Authorization', 'Bearer t-ada'));

        self::assertSame(403, Responses::status($other));
        self::assertInstanceOf(ResponseInterface::class, $own);
        self::assertSame(204, $own->getStatusCode());
        self::assertSame(['alan'], array_column($container->get(Users::class)->all(), 'name'));
    }
}
