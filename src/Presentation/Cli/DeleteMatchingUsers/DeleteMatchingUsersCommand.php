<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Turnout\Console\AnswersQuestions;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Console\Terminal;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\Pipeline;

/**
 * `users:delete-matching <prefix> [--yes]`: the use case run; its question answered on the terminal
 * (the users listed, then asked), or by its own `--yes`; its progress drawn as a bar. Not
 * confirmed: exit code 2, naming `--yes`; no user matching: a warning.
 *
 * @implements AnswersQuestions<DeleteMatchingUsersInput>
 */
#[Command('users:delete-matching', 'Delete the users whose name starts with a prefix')]
final readonly class DeleteMatchingUsersCommand implements AnswersQuestions
{
    public function answers(Terminal $terminal, object $input): array
    {
        return [
            Answer::to(
                ConfirmDeletion::class,
                static function (ConfirmDeletion $question) use ($terminal, $input): ?bool {
                    $terminal->listing($question->names);

                    return $terminal->confirm(
                        sprintf('Delete these %d users?', count($question->names)),
                        yes: $input->yes,
                    );
                },
            ),
        ];
    }

    /** @return Pipeline<DeleteMatchingUsersInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(DeleteMatchingUsersInput::class, 'Delete matching users command')
            ->pipe(ToDeleteMatching::class)
            ->pipe(DeleteMatchingUsers::class)
            ->pipe(SayDeleted::class)
            ->pipeError(SayNothingMatches::class)
            ->pipeError(AnswerNotConfirmed::class)
            ->pipeError(SomethingBroke::class);
    }
}
