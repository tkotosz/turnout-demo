<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\Shared\Component;

use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * A name or an email address taken, noted by a pipeline: logged (a dead end, `tee`), and given back as the
 * error it is. The log can be down: LogConflict gives LogUnavailable, and the conflict goes on all
 * the same.
 */
final readonly class NoteConflict
{
    /** @return Pipeline<UserAlreadyExists, UserAlreadyExists, UserAlreadyExists|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UserAlreadyExists::class, 'Note a conflict')
            ->tee(LogConflict::class)
            ->pipeError(ConflictWithoutLog::class);
    }
}
