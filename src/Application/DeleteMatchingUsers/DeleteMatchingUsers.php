<?php

declare(strict_types=1);

namespace Turnout\Demo\Application\DeleteMatchingUsers;

use Turnout\Demo\Application\DeleteMatchingUsers\Component\DeleteMatches;
use Turnout\Demo\Application\DeleteMatchingUsers\Component\FindMatches;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\DeletionNotConfirmed;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * Users deleted in bulk, by the start of their name: the users matching found, then, once the
 * deletion is confirmed for exactly those users, each deleted, reporting its progress. Who answers
 * the question (a terminal, a request) is not this use case's business.
 */
final readonly class DeleteMatchingUsers
{
    /** @return Pipeline<DeleteMatching, DeletedUsers, NoMatches|DeletionNotConfirmed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(DeleteMatching::class, 'Delete matching users')
            ->pipe(FindMatches::class)
            ->pipe(DeleteMatches::class);
    }
}
