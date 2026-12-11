<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\DeleteUser\Data\DeleteAccount;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Application\DeleteUser\Error\NotYourAccount;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\Error\WrongCredentials;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Tests\Stubs;

/** Signing in and deleting one's account, the use cases resolved with stubs. */
final class AccountTest extends TestCase
{
    public function testTheUserWhoseNameAndPasswordTheseAre(): void
    {
        $signIn = Stubs::resolve(new SignIn()(), Stubs::container());

        self::assertEquals(
            new User('ada', 'ada@example.com'),
            $signIn(new NameAndPassword('ada', 'analytical engine')),
        );
        self::assertEquals(new WrongCredentials(), $signIn(new NameAndPassword('ada', 'difference engine')));
        self::assertEquals(new WrongCredentials(), $signIn(new NameAndPassword('bob', 'analytical engine')));
    }

    public function testAUserDeletesTheirOwnAccountOnly(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteUser()(), $container);
        $ada = new User('ada', 'ada@example.com');

        self::assertEquals(new NotYourAccount('alan'), $delete(new DeleteAccount($ada, 'alan')));
        self::assertEquals($ada, $delete(new DeleteAccount($ada, 'ada')));
        self::assertSame(['alan'], array_column($container->get(Users::class)->all(), 'name'));
    }
}
