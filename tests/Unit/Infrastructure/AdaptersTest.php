<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Infrastructure\FixedTokens;
use Turnout\Demo\Infrastructure\InMemoryLog;

/**
 * The in-memory adapters that have no real one beside them: tokens, the log. Users and passwords
 * are the contract tests' (tests/Contract/).
 */
final class AdaptersTest extends TestCase
{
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
