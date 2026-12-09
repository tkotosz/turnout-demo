<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteUser;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Presentation\Http\Authenticate;
use Turnout\Http\Auth\Forbidden;
use Turnout\Http\Auth\Unauthorized;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * DELETE /users/{name}: signed in (authentication), the use case run (it decides whether the user
 * may: authorization), 204; someone else's account not allowed (403).
 */
final readonly class DeleteUserEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Delete a user endpoint')
            ->pipe(Route::delete('/users/{name}'))
            ->pipe(Authenticate::class)
            ->pipe(ToDeleteAccount::class)
            ->pipe(DeleteUser::class)
            ->pipe(RespondDeleted::class)
            ->pipeError(AnswerNotYours::class)
            ->pipeError(Unauthorized::class)
            ->pipeError(Forbidden::class);
    }
}
