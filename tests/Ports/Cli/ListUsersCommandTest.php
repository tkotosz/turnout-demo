<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Cli;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\ListUsers\Data\Listing;
use Turnout\Demo\Application\ListUsers\Data\PageOfUsers;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Demo\Application\ListUsers\ReadModel\ListedUser;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Presentation\Cli\ListUsers\ListUsersCommand;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;
use Turnout\Testing\StandIn;

/**
 * users:list: the first hundred users asked for, each printed on a line.
 * The use case is a stand-in, giving what each test says: the command's translation only.
 */
final class ListUsersCommandTest extends TestCase
{
    public function testTheUsersArePrintedOneALine(): void
    {
        $listUsers = StandIn::giving(
            new Listing([new ListedUser('ada', 'ada@example.com'), new ListedUser('alan', 'alan@example.org')], 1, 1),
        );

        $outcome = self::command(new NoInput(), $listUsers);

        self::assertEquals(new PageOfUsers(1, 100), $listUsers->received());
        self::assertEquals(Outcome::text('ada <ada@example.com>', 'alan <alan@example.org>'), $outcome);
    }

    public function testSomethingBrokeIsSaidWhereAndWhat(): void
    {
        $broke = new BrokenPipe(new RuntimeException('the store is down'), 'FindPage');

        $outcome = self::command(new NoInput(), StandIn::giving($broke));

        self::assertSame(Outcome::FAILURE, $outcome->code);
        self::assertSame('Something broke in FindPage: the store is down', $outcome->messages[0]->lines[0] ?? null);
    }

    private static function command(NoInput $input, StandIn $listUsers): Outcome
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([ListUsers::class => $listUsers])
            ->run(ListUsersCommand::class, $input);
    }
}
