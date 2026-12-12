<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Unit\Application\DeleteMatchingUsers;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\DeleteMatchingUsers\Component\DeleteMatches;
use Turnout\Demo\Application\DeleteMatchingUsers\Component\FindMatches;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\Matches;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Infrastructure\InMemoryUsers;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
use Turnout\Pipeline\Pipeline;
use Turnout\Pipeline\Progress;

/** Deleting matching users' components, each on its own. */
final class ComponentsTest extends TestCase
{
    public function testTheUsersWhoseNameStartsWithThePrefix(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $alan = TestUser::of('alan', 'alan@example.org');
        $find = new FindMatches(new InMemoryUsers([$ada, $alan, TestUser::of('grace', 'grace@example.com')]));

        self::assertEquals(new Matches([$ada, $alan]), $find(new DeleteMatching('a')));
        self::assertEquals(new NoMatches('z'), $find(new DeleteMatching('z')));
    }

    public function testTheUsersFoundAreDeletedOnceConfirmedReportingProgress(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $alan = TestUser::of('alan', 'alan@example.org');
        $users = new InMemoryUsers([$ada, $alan]);
        $reports = [];
        $answers = new AnswersBy(
            Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => true),
            Answer::to(Progress::class, static function (Progress $p) use (&$reports): null {
                $reports[] = "$p->done/$p->total";

                return null;
            }),
        );
        $delete = Pipeline::for(Matches::class)->pipe(new DeleteMatches($users));

        self::assertEquals(new DeletedUsers(['ada', 'alan']), $delete->run(new Matches([$ada, $alan]), null, $answers));
        self::assertEquals(
            [new ConfirmDeletion(['ada', 'alan'], TestUser::ids('ada', 'alan'))],
            $answers->asked(),
            'asked about exactly the users found',
        );
        self::assertSame(['1/2', '2/2'], $reports);
        self::assertSame([], $users->all());
    }

    public function testNothingIsDeletedUnlessConfirmed(): void
    {
        $ada = TestUser::of('ada', 'ada@example.com');
        $users = new InMemoryUsers([$ada]);
        $delete = Pipeline::for(Matches::class)->pipe(new DeleteMatches($users));
        $no = new AnswersBy(Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => false));

        $notConfirmed = new DeletionNotConfirmed(['ada'], TestUser::ids('ada'));
        self::assertEquals($notConfirmed, $delete->run(new Matches([$ada]), null, $no));
        self::assertEquals($notConfirmed, $delete(new Matches([$ada])), 'nobody to answer');
        self::assertCount(1, $users->all());
    }
}
