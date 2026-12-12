<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\SignIn;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\SignIn\Component\CheckCredentials;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** Signing in's component on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUserWhoseNameAndPasswordTheseAre(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $passwords = new InMemoryPasswords();
        $passwords->keep($ada->id, 'analytical engine');
        $check = new CheckCredentials(new InMemoryUsers([$ada]), $passwords);
        $wrong = new WrongCredentials();

        self::assertSame($ada, $check(new NameAndPassword('ada', 'analytical engine')));
        self::assertEquals($wrong, $check(new NameAndPassword('ada', 'difference engine')));
        self::assertEquals(
            $wrong,
            $check(new NameAndPassword('bob', 'analytical engine')),
            'no telling which was wrong',
        );
    }
}
