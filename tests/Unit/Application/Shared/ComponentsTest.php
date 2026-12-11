<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\Shared;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Infrastructure\InMemoryLog;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Application\Shared\Component\ConflictWithoutLog;
use Turnout\Demo\Application\Shared\Component\LogConflict;
use Turnout\Demo\Application\Shared\Component\NoteConflict;
use Turnout\Demo\Application\Shared\Component\SaveUser;
use Turnout\Demo\Application\Shared\Error\LogUnavailable;
use Turnout\Demo\Domain\Log;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Pipelines;

/** What the sign-up and the import share: saving a user, and a conflict noted in the log. */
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

        self::assertEquals(
            new LogUnavailable($conflict, 'the log is unavailable'),
            new LogConflict(new InMemoryLog(working: false))($conflict),
        );
    }

    public function testAConflictNotLoggedGoesOnAllTheSame(): void
    {
        $conflict = new UserAlreadyExists('ada@example.com');

        self::assertSame($conflict, new ConflictWithoutLog()(new LogUnavailable($conflict, 'down')));
    }

    public function testAConflictNotedIsLoggedAndGivenBack(): void
    {
        $log = new InMemoryLog();
        $conflict = new UserAlreadyExists('ada@example.com');

        $noted = TestContainer::create([Log::class => $log])
            ->get(Pipelines::class)
            ->run(NoteConflict::class, $conflict);

        self::assertSame($conflict, $noted);
        self::assertSame(['ada@example.com given again, already taken'], $log->lines);
    }

    public function testAConflictNotedWithTheLogDownIsGivenBackAllTheSame(): void
    {
        $conflict = new UserAlreadyExists('ada@example.com');

        $noted = TestContainer::create([Log::class => new InMemoryLog(working: false)])
            ->get(Pipelines::class)
            ->run(NoteConflict::class, $conflict);

        self::assertSame($conflict, $noted);
    }
}
