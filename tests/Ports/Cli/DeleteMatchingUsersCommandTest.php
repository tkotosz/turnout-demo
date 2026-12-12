<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Cli;

use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Demo\Presentation\Cli\DeleteMatchingUsers\DeleteMatchingUsersCommand;
use Turnout\Demo\Presentation\Cli\DeleteMatchingUsers\DeleteMatchingUsersInput;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipelines;
use Turnout\Testing\StandIn;

/**
 * users:delete-matching: the prefix read into a DeleteMatching, and each outcome. Answering the
 * question on the terminal is the end-to-end test's (it needs one).
 * The use case is a stand-in, giving what each test says: the command's translation only.
 */
final class DeleteMatchingUsersCommandTest extends TestCase
{
    public function testTheUsersDeletedAreSaid(): void
    {
        $deleteMatchingUsers = StandIn::giving(new DeletedUsers(['ada', 'alan']));

        $outcome = self::command(new DeleteMatchingUsersInput('a'), $deleteMatchingUsers);

        self::assertEquals(new DeleteMatching('a'), $deleteMatchingUsers->received());
        self::assertEquals(Outcome::success('Deleted 2 users: ada, alan'), $outcome);
    }

    public function testADeletionNotConfirmedIsAUsageError(): void
    {
        $outcome = self::command(
            new DeleteMatchingUsersInput('a'),
            StandIn::giving(new DeletionNotConfirmed(['ada', 'alan'], TestUser::ids('ada', 'alan'))),
        );

        self::assertEquals(
            Outcome::invalid(['confirm' => '2 users match, none deleted: answer yes, or pass --yes']),
            $outcome,
        );
    }

    public function testNoUserMatchingIsAWarning(): void
    {
        $outcome = self::command(new DeleteMatchingUsersInput('z'), StandIn::giving(new NoMatches('z')));

        self::assertEquals(
            Outcome::text()->with(Tone::Warning, 'No user\'s name starts with "z": nothing deleted.'),
            $outcome,
        );
    }

    private static function command(DeleteMatchingUsersInput $input, StandIn $deleteMatchingUsers): Outcome
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([DeleteMatchingUsers::class => $deleteMatchingUsers])
            ->run(DeleteMatchingUsersCommand::class, $input);
    }
}
