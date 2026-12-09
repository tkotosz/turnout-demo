<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ImportUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Demo\Application\ImportUsers\ImportUsers;
use Turnout\Demo\Presentation\Http\Answer\AnswerConflict;
use Turnout\Demo\Presentation\Http\Authenticate;
use Turnout\Http\Auth\Unauthorized;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users/import, signed in: the rows read from the JSON sent, the use case run, how many
 * were made answered with 201; the invalid rows with 422.
 */
final readonly class ImportUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Import users endpoint')
            ->pipe(Route::post('/users/import'))
            ->pipe(Authenticate::class)
            ->pipe(MapRequest::to(Import::class))
            ->pipe(ImportUsers::class)
            ->pipe(RespondImported::class)
            ->pipeError(ReportInvalidRows::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class)
            ->pipeError(Unauthorized::class);
    }
}
