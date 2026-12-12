<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Presentation\Http;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Presentation\Http\Authenticate;
use Turnout\Demo\Tests\TestUser;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Testing\Requests;

/** The user making a request: by a token, or a session's cookie; or why not. */
final class SignedInTest extends TestCase
{
    private InMemorySessions $sessions;

    private Authenticate $signedIn;

    protected function setUp(): void
    {
        $this->sessions = new InMemorySessions();
        $this->signedIn = new Authenticate(
            new InMemoryUsers([TestUser::of('ada', 'ada@example.com'), TestUser::of('alan', 'alan@example.org')]),
            new FixedTokens([
                't-alan' => TestUser::id('alan')->asString(),
                't-gone' => TestUser::id('bob')->asString(),
            ]),
            $this->sessions,
            SessionCookie::named('session'),
        );
    }

    public function testByAToken(): void
    {
        $matched = Requests::matched(
            Requests::to('POST', '/users/import')->withHeader('Authorization', 'Bearer t-alan'),
        );

        $signedIn = ($this->signedIn)($matched);

        self::assertInstanceOf(Authenticated::class, $signedIn);
        self::assertEquals(TestUser::of('alan', 'alan@example.org'), $signedIn->user);
    }

    public function testByASessionsCookie(): void
    {
        $session = $this->sessions->start(TestUser::id('ada')->asString());

        $signedIn = ($this->signedIn)(
            Requests::matched(Requests::to('DELETE', '/session')->withHeader('Cookie', "session=$session->id")),
        );

        self::assertInstanceOf(Authenticated::class, $signedIn);
        self::assertSame('ada', $signedIn->user->name->asString());
    }

    public function testASessionFromBeforeUsersHadIdsHasEnded(): void
    {
        $session = $this->sessions->start('ada');

        $refused = ($this->signedIn)(
            Requests::matched(Requests::to('DELETE', '/session')->withHeader('Cookie', "session=$session->id")),
        );

        self::assertEquals(new Unauthenticated('The session has ended: sign in again.'), $refused);
    }

    public function testOtherwiseWhyNot(): void
    {
        $reasons = [];
        $headers = ['Authorization' => 'Bearer t-nope', 'Cookie' => 'session=ended', 'X-None' => 'x'];
        foreach ($headers as $header => $value) {
            $refused = ($this->signedIn)(
                Requests::matched(Requests::to('DELETE', '/session')->withHeader($header, $value)),
            );
            self::assertInstanceOf(Unauthenticated::class, $refused);
            $reasons[] = $refused->reason;
        }

        self::assertSame(
            ['The token is not valid.', 'The session has ended: sign in again.', 'Sign in, or send a bearer token.'],
            $reasons,
        );
        self::assertInstanceOf(
            Unauthenticated::class,
            ($this->signedIn)(
                Requests::matched(Requests::to('POST', '/x')->withHeader('Authorization', 'Bearer t-gone')),
            ),
            "a token of a user who is gone",
        );
    }
}
