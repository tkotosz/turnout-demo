<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\CompareUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Presentation\Http\Answer\AnswerNoSuchUser;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /compare/{first}/{second}: the two users compared, 200; one not found goes on (404). */
final readonly class CompareUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Compare two users endpoint')
            ->pipe(Route::get('/compare/{first}/{second}'))
            ->pipe(MapRequest::to(Pair::class))
            ->pipe(CompareUsers::class)
            ->pipe(RespondWithComparison::class)
            ->pipeError(AnswerNoSuchUser::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class);
    }
}
