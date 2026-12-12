<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\Answer;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Demo\Domain\UserAlreadyExists;

/** The name or the email address is taken: the command fails (exit code 1). */
final readonly class AnswerTaken
{
    #[NoThrow]
    public function __invoke(UserAlreadyExists $e): Outcome
    {
        return Outcome::failure("$e->value is taken.");
    }
}
