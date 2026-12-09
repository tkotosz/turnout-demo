<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\SignUp;

use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Presentation\Cli\Answer\AnswerEmailTaken;
use Turnout\Pipeline\Pipeline;

/**
 * `users:sign-up`: the sign-up read from the command line, the use case run, the user made said;
 * its problems by field (exit code 2), an email address taken (exit code 1).
 */
#[Command('users:sign-up', 'Sign up a user')]
final readonly class SignUpCommand
{
    /** @return Pipeline<SignUpInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(SignUpInput::class, 'Sign up command')
            ->pipe(ToNewUser::class)
            ->pipe(SignUp::class)
            ->pipe(SaySignedUp::class)
            ->pipeError(ReportProblems::class)
            ->pipeError(AnswerEmailTaken::class)
            ->pipeError(SomethingBroke::class);
    }
}
