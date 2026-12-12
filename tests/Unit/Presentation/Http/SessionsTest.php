<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Http\SignIn\StartSession;
use Turnout\Demo\Presentation\Http\SignOut\EndSession;
use Turnout\Demo\Tests\TestUser;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Matched;
use Turnout\Testing\Requests;

use function Safe\preg_match;

/** A browser's session: started at sign-in, its id in a cookie; ended at sign-out. */
final class SessionsTest extends TestCase
{
    public function testASessionIsStartedAndItsIdSetInTheCookie(): void
    {
        $sessions = new InMemorySessions();

        $start = new StartSession($sessions, SessionCookie::named('session'), new Respond());
        $response = $start(TestUser::of('ada', 'ada@example.com'));

        self::assertSame([200, '{"name":"ada"}'], [$response->getStatusCode(), (string) $response->getBody()]);
        $cookie = '/^session=([0-9a-f]{64}); Expires=[^;]+; Path=\/; HttpOnly; Secure; SameSite=Lax$/';
        if (preg_match($cookie, $response->getHeaderLine('Set-Cookie'), $id) !== 1) {
            self::fail('the cookie set: ' . $response->getHeaderLine('Set-Cookie'));
        }
        self::assertArrayHasKey(1, $id);
        self::assertSame(TestUser::id('ada')->asString(), $sessions->find($id[1])?->user, 'the user, by id');
    }

    public function testTheSessionEndsAndItsCookieIsCleared(): void
    {
        $sessions = new InMemorySessions();
        $session = $sessions->start('ada');
        $request = Requests::to('DELETE', '/session')->withHeader('Cookie', "session=$session->id");

        $response = new EndSession($sessions, SessionCookie::named('session'), new Respond())(
            Authenticated::as(TestUser::of('ada', 'a@b'), new Matched($request, 'DELETE /session', [])),
        );

        self::assertSame(
            [204, 'session=; Max-Age=0; Path=/; HttpOnly; Secure; SameSite=Lax'],
            [$response->getStatusCode(), $response->getHeaderLine('Set-Cookie')],
        );
        self::assertNull($sessions->find($session->id));
    }
}
