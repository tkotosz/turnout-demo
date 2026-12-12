<?php

declare(strict_types=1);

namespace Turnout\Demo\Tests\Ports\Cli;

use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Domain\InvalidValue;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpCommand;
use Turnout\Demo\Presentation\Cli\SignUp\SignUpInput;
use Turnout\Demo\Tests\TestContainer;
use Turnout\Demo\Tests\TestUser;
use Turnout\Pipeline\Invalid;
use Turnout\Pipelines;
use Turnout\Testing\StandIn;

/**
 * users:sign-up: the input read into a NewUser, and each outcome of the sign-up.
 * The use case is a stand-in, giving what each test says: the command's translation only.
 */
final class SignUpCommandTest extends TestCase
{
    public function testTheUserMadeIsSaid(): void
    {
        $signUp = StandIn::giving(TestUser::of('grace', 'grace@example.com'));

        $outcome = self::command(new SignUpInput('grace', 'grace@example.com', 'correct horse', terms: true), $signUp);

        self::assertEquals(
            new NewUser('grace', 'grace@example.com', 'correct horse', 'correct horse', 'yes'),
            $signUp->received(),
        );
        self::assertEquals(Outcome::success('Signed up grace <grace@example.com>.'), $outcome);
    }

    public function testEveryProblemIsAUsageErrorByField(): void
    {
        $problems = new Invalid([
            'name' => new InvalidValue('at least 2 characters'),
            'terms' => new InvalidValue('accepted'),
        ]);

        $outcome = self::command(new SignUpInput('g', 'g@example.com', 'correct horse'), StandIn::giving($problems));

        self::assertEquals(Outcome::invalid(['name' => 'at least 2 characters', 'terms' => 'accepted']), $outcome);
    }

    public function testAnEmailTakenIsAFailure(): void
    {
        $outcome = self::command(
            new SignUpInput('grace', 'ada@example.com', 'correct horse', terms: true),
            StandIn::giving(UserAlreadyExists::email('ada@example.com')),
        );

        self::assertEquals(Outcome::failure('ada@example.com is taken.'), $outcome);
    }

    private static function command(SignUpInput $input, StandIn $signUp): Outcome
    {
        return TestContainer::create()->get(Pipelines::class)
            ->with([SignUp::class => $signUp])
            ->run(SignUpCommand::class, $input);
    }
}
