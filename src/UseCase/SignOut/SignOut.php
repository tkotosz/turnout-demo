<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignOut;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Http\SignedIn;
use Turnout\Demo\UseCase\SignOut\Component\EndSession;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** DELETE /session: signed in, the session ended and its cookie cleared. */
final readonly class SignOut
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign out')
            ->pipe(Route::delete('/session'))
            ->pipe(SignedIn::class)
            ->pipe(EndSession::class);
    }
}
