<?php

declare(strict_types=1);

namespace Turnout\Demo\Import;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Conflict\AnswerConflict;
use Turnout\Demo\Unreadable;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\SaveUser;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users/import: every row checked, every problem at once (`validateEach`); then each saved
 * (`each`), the first conflict stopping it.
 */
final class ImportUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unreadable|BrokenPipe> */
    public static function pipeline(Users $users, Log $log): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Import users')
            ->pipe(Route::post('/users/import'))
            ->pipe(new ReadRows())
            ->pipe(Pipeline::validateEach(Pipeline::for(Row::class, 'Check a row')->pipe(new CheckRow())))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Save a user')->pipe(new SaveUser($users))))
            ->pipe(new Imported())
            ->pipeError(AnswerConflict::pipeline($log))
            ->pipeError(new ReportInvalidRows());
    }
}
