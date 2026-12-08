<?php

declare(strict_types=1);

namespace Turnout\Demo\Import;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Conflict\AnswerConflict;
use Turnout\Demo\Unreadable;
use Turnout\Demo\Users\SaveUser;
use Turnout\Demo\Users\User;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users/import: every row checked, every problem at once (`validateEach`); then each saved
 * (`each`), the first conflict stopping it.
 */
final readonly class ImportUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unreadable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Import users')
            ->pipe(Route::post('/users/import'))
            ->pipe(ReadRows::class)
            ->pipe(Pipeline::validateEach(Pipeline::for(Row::class, 'Check a row')->pipe(CheckRow::class)))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Save a user')->pipe(SaveUser::class)))
            ->pipe(Imported::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(ReportInvalidRows::class);
    }
}
