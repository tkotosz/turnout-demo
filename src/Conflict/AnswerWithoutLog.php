<?php

declare(strict_types=1);

namespace Turnout\Demo\Conflict;

use Psr\Http\Message\ResponseInterface;

/** The conflict could not be logged: it is answered all the same. */
final readonly class AnswerWithoutLog
{
    public function __construct(private Conflict $conflict = new Conflict())
    {
    }

    public function __invoke(LogUnavailable $e): ResponseInterface
    {
        return ($this->conflict)($e->conflict);
    }
}
