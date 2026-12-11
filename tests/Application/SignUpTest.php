<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\Error\Problem;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\Passwords;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Tests\Stubs;
use Turnout\Pipeline\Invalid;

/** Signing up, the use case resolved with stubs and given a new user: no request, no response. */
final class SignUpTest extends TestCase
{
    private const array FIELDS = [
        'name' => 'grace',
        'email' => 'grace@example.com',
        'password' => 'correct horse',
        'confirmPassword' => 'correct horse',
        'terms' => 'yes',
    ];

    public function testTheUserIsMadeAndTheirPasswordKept(): void
    {
        $container = Stubs::container();

        $made = Stubs::resolve(new SignUp()(), $container)(new NewUser(...self::FIELDS));

        self::assertEquals(new User('grace', 'grace@example.com'), $made);
        self::assertTrue($container->get(Passwords::class)->matches('grace', 'correct horse'));
    }

    public function testEveryProblemAtOnceByField(): void
    {
        $invalid = Stubs::resolve(new SignUp()(), Stubs::container())(new NewUser('g', 'nope'));

        self::assertEquals(new Invalid([
            'name' => new Problem('at least 2 characters'),
            'email' => new Problem('an email address, with an @'),
            'password' => new Problem('at least 8 characters'),
            'terms' => new Problem('accepted'),
        ]), $invalid, 'the confirmation matches the (empty) password');
    }

    public function testAnEmailTakenIsNotedAndGivenBack(): void
    {
        $container = Stubs::container([Log::class => $log = new InMemoryLog()]);

        $taken = Stubs::resolve(new SignUp()(), $container)(
            new NewUser(...[...self::FIELDS, 'email' => 'ada@example.com']),
        );

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $taken);
        self::assertSame(['ada@example.com given again, already taken'], $log->lines);
    }

    public function testWithTheLogDownTheConflictGoesOnAllTheSame(): void
    {
        $container = Stubs::container([Log::class => new InMemoryLog(working: false)]);

        $taken = Stubs::resolve(new SignUp()(), $container)(
            new NewUser(...[...self::FIELDS, 'email' => 'ada@example.com']),
        );

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $taken);
    }
}
