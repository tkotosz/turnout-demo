<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ImportUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Domain\User;
use Turnout\Demo\Http\SignedIn;
use Turnout\Demo\UseCase\ImportUsers\Component\CheckRow;
use Turnout\Demo\UseCase\ImportUsers\Component\Imported;
use Turnout\Demo\UseCase\ImportUsers\Component\ReportInvalidRows;
use Turnout\Demo\UseCase\ImportUsers\Component\RowsOf;
use Turnout\Demo\UseCase\ImportUsers\Data\Import;
use Turnout\Demo\UseCase\ImportUsers\Data\Row;
use Turnout\Demo\UseCase\Shared\Component\AnswerConflict;
use Turnout\Demo\UseCase\Shared\Component\SaveUser;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users/import, signed in: every row checked, every problem at once (`validateEach`); then
 * each saved (`each`), the first conflict stopping it.
 */
final readonly class ImportUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|InvalidInput|UnreadableBody|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Import users')
            ->pipe(Route::post('/users/import'))
            ->pipe(SignedIn::class)
            ->pipe(MapRequest::to(Import::class))
            ->pipe(RowsOf::class)
            ->pipe(Pipeline::validateEach(Pipeline::for(Row::class, 'Check a row')->pipe(CheckRow::class)))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Save a user')->pipe(SaveUser::class)))
            ->pipe(Imported::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(ReportInvalidRows::class);
    }
}
