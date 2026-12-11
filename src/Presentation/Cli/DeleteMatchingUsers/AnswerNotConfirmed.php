<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\DeleteMatchingUsers;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;

/** Not confirmed (answered no, or no terminal to ask on): nothing deleted, `--yes` named (exit code 2). */
final readonly class AnswerNotConfirmed
{
    #[NoThrow]
    public function __invoke(DeletionNotConfirmed $e): Outcome
    {
        return Outcome::invalid([
            'confirm' => sprintf(
                '%s, none deleted: answer yes, or pass --yes',
                count($e->names) === 1 ? '1 user matches' : count($e->names) . ' users match',
            ),
        ]);
    }
}
