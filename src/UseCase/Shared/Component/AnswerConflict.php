<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\Shared\Component;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\UserAlreadyExists;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * An email address taken, answered by a pipeline: logged (a dead end, `tee`), then a 409. The log
 * can be down: LogConflict gives LogUnavailable, and the conflict is answered all the same.
 */
final readonly class AnswerConflict
{
    /** @return Pipeline<UserAlreadyExists, ResponseInterface, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UserAlreadyExists::class, 'Answer a conflict')
            ->tee(LogConflict::class)
            ->pipe(Conflict::class)
            ->pipeError(AnswerWithoutLog::class);
    }
}
