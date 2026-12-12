<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\SignUp;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\SignUp\Component\CheckConfirmation;
use Turnout\Demo\Application\SignUp\Component\CheckEmail;
use Turnout\Demo\Application\SignUp\Component\CheckName;
use Turnout\Demo\Application\SignUp\Component\CheckPassword;
use Turnout\Demo\Application\SignUp\Component\CheckTerms;
use Turnout\Demo\Application\SignUp\Component\NewAccount;
use Turnout\Demo\Application\SignUp\Component\SaveAccount;
use Turnout\Demo\Application\SignUp\Data\Account;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Data\ValidSignUp;
use Turnout\Demo\Domain\EmailAddress;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserName;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;

/** The sign-up's components, each on its own: no pipeline, no request. */
final class ComponentsTest extends TestCase
{
    public function testEachCheckGivesItsValueOrWhatIsWrong(): void
    {
        $good = new NewUser('grace', 'grace@example.com', 'correct horse', 'correct horse', 'yes');
        $bad = new NewUser('g', 'grace', 'short', 'other', 'no');

        self::assertEquals([
            UserName::from('grace'),
            EmailAddress::from('grace@example.com'),
            'correct horse',
            'correct horse',
            true,
        ], [
            new CheckName()($good),
            new CheckEmail()($good),
            new CheckPassword()($good),
            new CheckConfirmation()($good),
            new CheckTerms()($good),
        ]);
        self::assertEquals([
            new InvalidValue('at least 2 characters'),
            new InvalidValue('an email address, with an @'),
            new InvalidValue('at least 8 characters'),
            new InvalidValue('the same password, typed again'),
            new InvalidValue('accepted'),
        ], [
            new CheckName()($bad),
            new CheckEmail()($bad),
            new CheckPassword()($bad),
            new CheckConfirmation()($bad),
            new CheckTerms()($bad),
        ]);
    }

    public function testTheCheckedFieldsMakeAnAccountOfANewUser(): void
    {
        $users = new InMemoryUsers();
        $grace = TestUser::of('grace', 'grace@example.com');

        $account = new NewAccount($users)(
            new ValidSignUp($grace->name, $grace->email, 'correct horse', 'correct horse', terms: true),
        );

        $id = new InMemoryUsers()->nextId();
        self::assertEquals(new Account(new User($id, $grace->name, $grace->email), 'correct horse'), $account);
    }

    public function testSavingAnAccountKeepsTheUserAndTheirPassword(): void
    {
        $users = new InMemoryUsers();
        $passwords = new InMemoryPasswords();

        $saved = new SaveAccount($users, $passwords)(
            new Account(TestUser::of('grace', 'grace@example.com'), 'correct horse'),
        );

        self::assertEquals(TestUser::of('grace', 'grace@example.com'), $saved);
        self::assertEquals([$saved], $users->all());
        self::assertTrue($passwords->matches(TestUser::id('grace'), 'correct horse'));
    }

    public function testAnEmailTakenKeepsNeither(): void
    {
        $users = new InMemoryUsers([TestUser::of('ada', 'ada@example.com')]);
        $passwords = new InMemoryPasswords();

        $ada2 = TestUser::of('ada2', 'ada@example.com');
        $taken = new SaveAccount($users, $passwords)(new Account($ada2, 'correct horse'));

        self::assertEquals(UserAlreadyExists::email('ada@example.com'), $taken);
        self::assertFalse($passwords->matches(TestUser::id('ada2'), 'correct horse'));
    }

    public function testAStoreThatIsDownThrows(): void
    {
        $this->expectExceptionMessageIsOrContains('the user store is down');

        new SaveAccount(new InMemoryUsers(up: false), new InMemoryPasswords())(
            new Account(TestUser::of('grace', 'grace@example.com'), 'x'),
        );
    }
}
