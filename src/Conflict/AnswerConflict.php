<?php

declare(strict_types=1);

namespace Turnout\Demo\Conflict;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\UserAlreadyExists;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * An email address taken, answered by a pipeline: logged (a dead end, `tee`), then a 409. The log
 * can be down: LogConflict gives LogUnavailable, and the conflict is answered all the same.
 */
final readonly class AnswerConflict
{
    public function __construct(private Log $log)
    {
    }

    /** @return Pipeline<UserAlreadyExists, ResponseInterface, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UserAlreadyExists::class, 'Answer a conflict')
            ->tee(new LogConflict($this->log))
            ->pipe(new Conflict())
            ->pipeError(new AnswerWithoutLog());
    }
}
