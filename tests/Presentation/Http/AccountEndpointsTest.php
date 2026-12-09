<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use Turnout\Demo\Tests\Stubs;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Http\Auth\NotAllowed;
use Turnout\Http\Auth\Unauthenticated;

/** Signing in, out, and deleting one's account: the endpoints resolved with stubs, the session's cookie carried along. */
final class AccountEndpointsTest extends TestCase
{
    public function testSignInThenOut(): void
    {
        $container = Stubs::container();

        $signedIn = Stubs::resolve(new SignInEndpoint()(), $container)(Requests::form('/session', ['name' => 'ada', 'password' => 'analytical engine']));
        self::assertInstanceOf(ResponseInterface::class, $signedIn);
        $cookie = explode(';', $signedIn->getHeaderLine('Set-Cookie'))[0];
        $signOut = Stubs::resolve(new SignOutEndpoint()(), $container);
        $signedOut = $signOut(Requests::to('DELETE', '/session')->withHeader('Cookie', $cookie));

        self::assertSame([200, '{"name":"ada"}'], [$signedIn->getStatusCode(), (string) $signedIn->getBody()]);
        self::assertInstanceOf(ResponseInterface::class, $signedOut);
        self::assertSame(204, $signedOut->getStatusCode());
        self::assertInstanceOf(Unauthenticated::class, $signOut(Requests::to('DELETE', '/session')->withHeader('Cookie', $cookie)), 'the session has ended');
    }

    public function testAWrongPasswordIsLeftToTheApplication(): void
    {
        self::assertInstanceOf(Unauthenticated::class, Stubs::resolve(new SignInEndpoint()(), Stubs::container())(Requests::form('/session', ['name' => 'ada', 'password' => 'nope'])));
    }

    public function testAUserDeletesTheirOwnAccountOnly(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteUserEndpoint()(), $container);

        $other = $delete(Requests::to('DELETE', '/users/alan')->withHeader('Authorization', 'Bearer t-ada'));
        $own = $delete(Requests::to('DELETE', '/users/ada')->withHeader('Authorization', 'Bearer t-ada'));

        self::assertInstanceOf(NotAllowed::class, $other);
        self::assertInstanceOf(ResponseInterface::class, $own);
        self::assertSame(204, $own->getStatusCode());
        self::assertSame(['alan'], array_column($container->get(Users::class)->all(), 'name'));
    }
}
