<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\SignIn;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\UseCase\SignIn\Component\CheckCredentials;
use Turnout\Demo\UseCase\SignIn\Component\StartSession;
use Turnout\Demo\UseCase\SignIn\Data\SignInForm;
use Turnout\Http\Auth\InMemorySessions;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Unauthenticated;

/** Signing in's components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUserWhoseNameAndPasswordTheseAre(): void
    {
        $ada = new User('ada', 'ada@example.com');
        $check = new CheckCredentials(new InMemoryUsers([$ada]), new InMemoryPasswords(['ada' => 'analytical engine']));
        $wrong = new Unauthenticated('The name or the password is wrong.', challenge: '');

        self::assertSame($ada, $check(new SignInForm('ada', 'analytical engine')));
        self::assertEquals($wrong, $check(new SignInForm('ada', 'difference engine')));
        self::assertEquals($wrong, $check(new SignInForm('bob', 'analytical engine')), 'no telling which was wrong');
    }

    public function testASessionIsStartedAndItsIdSetInTheCookie(): void
    {
        $sessions = new InMemorySessions();

        $response = new StartSession($sessions, SessionCookie::named('session'))(new User('ada', 'ada@example.com'));

        self::assertSame([200, '{"name":"ada"}'], [$response->getStatusCode(), (string) $response->getBody()]);
        if (preg_match('/^session=([0-9a-f]{64}); Expires=[^;]+; Path=\/; HttpOnly; Secure; SameSite=Lax$/', $response->getHeaderLine('Set-Cookie'), $id) !== 1) {
            self::fail('the cookie set: ' . $response->getHeaderLine('Set-Cookie'));
        }
        self::assertSame('ada', $sessions->find($id[1])?->user);
    }
}
