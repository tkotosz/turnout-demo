<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * The part of the endpoint whose question is answered from the request: the request made the use
 * case's command, and the use case run. The endpoint runs it inside `Pipeline::answering()`, so
 * the token the request sent back answers the question the use case asks.
 */
final readonly class DeleteWhatTheRequestConfirms
{
    /** @return Pipeline<DeleteMatchingRequest, DeletedUsers, NoMatches|DeletionNotConfirmed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(DeleteMatchingRequest::class, 'Delete what the request confirms')
            ->pipe(ToDeleteMatching::class)
            ->pipe(DeleteMatchingUsers::class);
    }
}
