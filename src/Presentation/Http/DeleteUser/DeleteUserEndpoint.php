<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteUser;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteUser\DeleteUser;
use Turnout\Demo\Presentation\Http\SignedIn;
use Turnout\Http\Auth\NotAllowed;
use Turnout\Http\Auth\Unauthenticated;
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
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|NotAllowed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Delete a user endpoint')
            ->pipe(Route::delete('/users/{name}'))
            ->pipe(SignedIn::class)
            ->pipe(AccountToDelete::class)
            ->pipe(DeleteUser::class)
            ->pipe(Deleted::class)
            ->pipeError(NotYours::class);
    }
}
