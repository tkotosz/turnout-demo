<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\UseCase\Shared;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\UseCase\Shared\Component\AnswerWithoutLog;
use Turnout\Demo\UseCase\Shared\Component\Conflict;
use Turnout\Demo\UseCase\Shared\Component\LogConflict;
use Turnout\Demo\UseCase\Shared\Component\SaveUser;
use Turnout\Demo\UseCase\Shared\Error\LogUnavailable;

/** What the sign-up and the import share: saving a user, and a conflict logged and answered. */
final class ComponentsTest extends TestCase
{
    public function testAUserIsSavedOrTheirEmailIsTaken(): void
    {
        $save = new SaveUser(new InMemoryUsers([new User('ada', 'ada@example.com')]));

        self::assertEquals(new User('grace', 'grace@example.com'), $save(new User('grace', 'grace@example.com')));
        self::assertEquals(new UserAlreadyExists('ada@example.com'), $save(new User('ada2', 'ada@example.com')));
    }

    public function testAConflictIsLogged(): void
    {
        $log = new InMemoryLog();

        self::assertNull(new LogConflict($log)(new UserAlreadyExists('ada@example.com')));
        self::assertSame(['ada@example.com given again, already taken'], $log->lines);
    }

    public function testALogThatIsDownGivesLogUnavailableHoldingTheConflict(): void
    {
        $conflict = new UserAlreadyExists('ada@example.com');

        self::assertEquals(new LogUnavailable($conflict, 'the log is unavailable'), new LogConflict(new InMemoryLog(working: false))($conflict));
    }

    public function testAConflictIsAnsweredWithOrWithoutTheLog(): void
    {
        $conflict = new UserAlreadyExists('ada@example.com');
        $expected = [409, '{"title":"Email taken","status":409,"detail":"ada@example.com is taken."}'];

        $answered = new Conflict()($conflict);
        $withoutLog = new AnswerWithoutLog()(new LogUnavailable($conflict, 'down'));

        self::assertSame($expected, [$answered->getStatusCode(), (string) $answered->getBody()]);
        self::assertSame($expected, [$withoutLog->getStatusCode(), (string) $withoutLog->getBody()]);
    }
}
