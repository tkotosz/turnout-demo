<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Demo\Tests\TestUser;
use Turnout\Http\Auth\Sessions;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/**
 * DELETE /session: no use case behind it, only the session's own work: the session the cookie
 * names ended, the cookie cleared; a session ended already is 401.
 */
final class SignOutEndpointTest extends TestCase
{
    public function testTheSessionIsEndedAndItsCookieCleared(): void
    {
        $container = AdaToken::container();
        $session = $container->get(Sessions::class)->start(TestUser::id('ada')->asString());
        $signOut = $container->get(Pipelines::class)->resolve(SignOutEndpoint::class);
        $request = Requests::withCookie(Requests::to('DELETE', '/session'), 'session', $session->id);

        $signedOut = $signOut($request);
        $again = $signOut($request);

        self::assertSame(204, Responses::status($signedOut));
        self::assertSame('', Responses::cookie($signedOut, 'session'));
        self::assertSame(401, Responses::status($again), 'the session has ended');
    }
}
