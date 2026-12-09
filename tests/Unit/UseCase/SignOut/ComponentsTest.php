<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\SignOut;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Tests\Requests;
use Turnout\Demo\UseCase\SignOut\Component\EndSession;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\SessionCookie;

/** Signing out's component on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheSessionEndsAndItsCookieIsCleared(): void
    {
        $sessions = new InMemorySessions();
        $session = $sessions->start('ada');
        $request = Requests::to('DELETE', '/session')->withHeader('Cookie', "session=$session->id");

        $response = new EndSession($sessions, SessionCookie::named('session'))(Authenticated::as(new User('ada', 'a@b'), Requests::matched($request)));

        self::assertSame([204, 'session=; Max-Age=0; Path=/; HttpOnly; Secure; SameSite=Lax'], [$response->getStatusCode(), $response->getHeaderLine('Set-Cookie')]);
        self::assertNull($sessions->find($session->id));
    }
}
