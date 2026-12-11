<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Demo\Tests\Stubs;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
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
        $request = Requests::json('/users/delete-matching', ['prefix' => 'a'])
            ->withHeader('Authorization', 'Bearer t-ada');
        $confirming = static fn (array $names): AnswersBy => new AnswersBy(
            Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => $q->names === $names),
        );

        $asked = $delete->run($request);
        $other = $delete->run($request, null, $confirming(['ada']));
        $deleted = $delete->run($request, null, $confirming(['ada', 'alan']));

        self::assertInstanceOf(ResponseInterface::class, $asked);
        self::assertSame([
            428,
            '{"title":"Confirm the deletion","status":428,'
            . '"detail":"2 users match: send the request again with \\"confirm\\" set to their names.",'
            . '"confirm":["ada","alan"]}',
        ], [$asked->getStatusCode(), (string) $asked->getBody()]);
        self::assertInstanceOf(ResponseInterface::class, $other);
        self::assertSame(428, $other->getStatusCode(), 'not the users that match');
        self::assertInstanceOf(ResponseInterface::class, $deleted);
        self::assertSame(
            [200, '{"deleted":["ada","alan"]}'],
            [$deleted->getStatusCode(), (string) $deleted->getBody()],
        );
        self::assertSame([], $container->get(Users::class)->all());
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
