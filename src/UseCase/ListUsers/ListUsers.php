<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\ListUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\UseCase\ListUsers\Component\AllUsers;
use Turnout\Demo\UseCase\ListUsers\Component\Audit;
use Turnout\Demo\UseCase\ListUsers\Component\Listed;
use Turnout\Http\Negotiation\Negotiate;
use Turnout\Http\Negotiation\NoAcceptableType;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users: every user, as JSON or CSV (`Accept`), the listing audited on the way (`tee`). */
final readonly class ListUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|NoAcceptableType|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'List users')
            ->pipe(Route::get('/users'))
            ->pipe(Negotiate::from(['application/json', 'text/csv']))
            ->pipe(AllUsers::class)
            ->tee(Audit::class)
            ->pipe(Listed::class);
    }
}
