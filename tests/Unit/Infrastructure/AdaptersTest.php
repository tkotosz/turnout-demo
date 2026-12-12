<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Tests\TestUser;

/**
 * The in-memory adapters that have no real one beside them: tokens, the log. Users and passwords
 * are the contract tests' (tests/Contract/).
 */
final class AdaptersTest extends TestCase
{
    public function testATokenIsOfItsUser(): void
    {
        $ada = TestUser::id('ada');
        $tokens = new FixedTokens(['t-ada' => $ada->asString()]);

        self::assertEquals([$ada, null], [$tokens->user('t-ada'), $tokens->user('t-bob')]);
    }

    public function testATokenOfSomethingNotAUserIdIsAMistake(): void
    {
        $this->expectExceptionObject(new RuntimeException("A token's user is not a user id: ada"));

        new FixedTokens(['t-ada' => 'ada']);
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
