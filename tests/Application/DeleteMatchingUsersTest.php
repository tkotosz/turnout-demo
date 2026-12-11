<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Application;

use PHPUnit\Framework\TestCase;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Domain\Users;
use Turnout\Demo\Tests\Stubs;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;

/** Deleting matching users, on commands, its question answered by the test. */
final class DeleteMatchingUsersTest extends TestCase
{
    public function testTheMatchingUsersAreDeletedOnceConfirmed(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteMatchingUsers()(), $container);
        $answers = new AnswersBy(Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => true));

        self::assertEquals(new DeletedUsers(['ada', 'alan']), $delete->run(new DeleteMatching('a'), null, $answers));
        self::assertEquals([new ConfirmDeletion(['ada', 'alan'])], $answers->asked());
        self::assertSame([], $container->get(Users::class)->all());
    }

    public function testNotConfirmedOrNoneMatchingDeletesNothing(): void
    {
        $container = Stubs::container();
        $delete = Stubs::resolve(new DeleteMatchingUsers()(), $container);

        self::assertEquals(new DeletionNotConfirmed(['ada', 'alan']), $delete(new DeleteMatching('a')));
        self::assertEquals(new NoMatches('z'), $delete->run(
            new DeleteMatching('z'),
            null,
            new AnswersBy(Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $q): bool => true)),
        ));
        self::assertCount(2, $container->get(Users::class)->all());
    }
}
