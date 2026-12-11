<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Tests\Stubs;

/**
 * Signing up, the use case resolved with stubs and given a new user: what the log is told. What a
 * person sees of signing up is in features/accounts.feature.
 */
final class SignUpTest extends TestCase
{
    private const array FIELDS = [
        'name' => 'grace',
        'email' => 'grace@example.com',
        'password' => 'correct horse',
        'confirmPassword' => 'correct horse',
        'terms' => 'yes',
    ];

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
