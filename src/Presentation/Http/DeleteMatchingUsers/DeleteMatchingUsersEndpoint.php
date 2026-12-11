<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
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
 * POST /users/delete-matching `{"prefix": "a"}`: signed in, the use case run, its question answered
 * from the request (ConfirmFromRequest): the first request gets 428 with the users that match and a
 * token for them, the second sends the token back (`"confirm": "…"`) and gets 200 with the users
 * deleted. No user matching: 404. (A demo: any user signed in may; an application checks a role.)
 */
final readonly class DeleteMatchingUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Delete matching users endpoint')
            ->pipe(Route::post('/users/delete-matching'))
            ->pipe(Authenticate::class)
            ->pipe(MapRequest::to(DeleteMatchingRequest::class))
            ->pipe(Pipeline::answering(
                ConfirmFromRequest::class,
                Pipeline::for(DeleteMatchingRequest::class, 'Delete what the request confirms')
                    ->pipe(ToDeleteMatching::class)
                    ->pipe(DeleteMatchingUsers::class),
            ))
            ->pipe(RespondDeletedThem::class)
            ->pipeError(AskToConfirm::class)
            ->pipeError(AnswerNothingMatches::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class)
            ->pipeError(Unauthorized::class);
    }
}
