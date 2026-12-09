<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignOut;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Presentation\Http\SignedIn;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** DELETE /session: signed in, the session ended and its cookie cleared. HTTP only: no use case. */
final readonly class SignOutEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign out endpoint')
            ->pipe(Route::delete('/session'))
            ->pipe(SignedIn::class)
            ->pipe(EndSession::class);
    }
}
