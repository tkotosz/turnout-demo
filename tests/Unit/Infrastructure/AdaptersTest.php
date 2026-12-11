<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryPasswords;
use Turnout\Demo\Infrastructure\InMemoryUsers;

/** The stub adapters behave as the domain's interfaces say. */
final class AdaptersTest extends TestCase
{
    public function testUsersAreKeptFoundAndRemoved(): void
    {
        $users = new InMemoryUsers([new User('ada', 'ada@example.com')]);

        self::assertEquals(new UserAlreadyExists('ada@example.com'), $users->add(new User('ada2', 'ada@example.com')));
        $users->add(new User('grace', 'grace@example.com'));
        $users->remove('ada');

        self::assertEquals([new User('grace', 'grace@example.com')], $users->all());
        self::assertEquals(new UserNotFound('ada'), $users->find('ada'));
    }

    public function testPasswordsAreKeptAsHashes(): void
    {
        $passwords = new InMemoryPasswords(['ada' => 'analytical engine']);

        self::assertTrue($passwords->matches('ada', 'analytical engine'));
        self::assertFalse($passwords->matches('ada', 'analytical'));
        self::assertFalse($passwords->matches('bob', 'analytical engine'));
    }

    public function testATokenIsOfItsUser(): void
    {
        $tokens = new FixedTokens(['t-ada' => 'ada']);

        self::assertSame(['ada', null], [$tokens->user('t-ada'), $tokens->user('t-bob')]);
    }

    public function testALogThatIsDownThrows(): void
    {
        $log = new InMemoryLog();
        $log->write('one');
        self::assertSame(['one'], $log->lines);

        $this->expectExceptionMessageIsOrContains('the log is unavailable');
        new InMemoryLog(working: false)->write('two');
    }
}
