<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\SignUp;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Application\SignUp\Component\CheckConfirmation;
use Turnout\Demo\Application\SignUp\Component\CheckEmail;
use Turnout\Demo\Application\SignUp\Component\CheckName;
use Turnout\Demo\Application\SignUp\Component\CheckPassword;
use Turnout\Demo\Application\SignUp\Component\CheckTerms;
use Turnout\Demo\Application\SignUp\Component\NewAccount;
use Turnout\Demo\Application\SignUp\Component\SaveAccount;
use Turnout\Demo\Application\SignUp\Data\Account;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;

/** The sign-up's components, each on its own: no pipeline, no request. */
final class ComponentsTest extends TestCase
{
    public function testEachCheckGivesItsFieldOrAProblem(): void
    {
        $good = new NewUser('grace', 'grace@example.com', 'correct horse', 'correct horse', 'yes');
        $bad = new NewUser('g', 'grace', 'short', 'other', 'no');

        self::assertSame(['grace', 'grace@example.com', 'correct horse', 'correct horse', true], [
            new CheckName()($good),
            new CheckEmail()($good),
            new CheckPassword()($good),
            new CheckConfirmation()($good),
            new CheckTerms()($good),
        ]);
        self::assertEquals([
            new Problem('at least 2 characters'),
            new Problem('an email address, with an @'),
            new Problem('at least 8 characters'),
            new Problem('the same password, typed again'),
            new Problem('accepted'),
        ], [
            new CheckName()($bad),
            new CheckEmail()($bad),
            new CheckPassword()($bad),
            new CheckConfirmation()($bad),
            new CheckTerms()($bad),
        ]);
    }

    public function testTheCheckedFieldsMakeAnAccount(): void
    {
        $account = new NewAccount()([
            'name' => 'grace',
            'email' => 'grace@example.com',
            'password' => 'correct horse',
            'confirmPassword' => 'correct horse',
            'terms' => true,
        ]);

        self::assertEquals(new Account(new User('grace', 'grace@example.com'), 'correct horse'), $account);
    }

    public function testSavingAnAccountKeepsTheUserAndTheirPassword(): void
    {
        $users = new InMemoryUsers();
        $passwords = new InMemoryPasswords();

        $saved = new SaveAccount($users, $passwords)(
            new Account(new User('grace', 'grace@example.com'), 'correct horse'),
        );

        self::assertEquals(new User('grace', 'grace@example.com'), $saved);
        self::assertEquals([$saved], $users->all());
        self::assertTrue($passwords->matches('grace', 'correct horse'));
    }

    public function testAnEmailTakenKeepsNeither(): void
    {
        $users = new InMemoryUsers([new User('ada', 'ada@example.com')]);
        $passwords = new InMemoryPasswords();

        $taken = new SaveAccount($users, $passwords)(new Account(new User('ada2', 'ada@example.com'), 'correct horse'));

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $taken);
        self::assertFalse($passwords->matches('ada2', 'correct horse'));
    }

    public function testAStoreThatIsDownThrows(): void
    {
        $this->expectExceptionMessageIsOrContains('the user store is down');

        new SaveAccount(new InMemoryUsers(up: false), new InMemoryPasswords())(
            new Account(new User('grace', 'grace@example.com'), 'x'),
        );
    }
}
