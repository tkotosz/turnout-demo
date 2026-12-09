<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\DeleteUser;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Http\SignedIn;
use Turnout\Demo\UseCase\DeleteUser\Component\Deleted;
use Turnout\Demo\UseCase\DeleteUser\Component\OwnAccount;
use Turnout\Demo\UseCase\DeleteUser\Component\RemoveUser;
use Turnout\Http\Auth\NotAllowed;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** DELETE /users/{name}: signed in (authentication), as that user (authorization), the user removed. */
final readonly class DeleteUser
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|NotAllowed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Delete a user')
            ->pipe(Route::delete('/users/{name}'))
            ->pipe(SignedIn::class)
            ->pipe(OwnAccount::class)
            ->pipe(RemoveUser::class)
            ->pipe(Deleted::class);
    }
}
