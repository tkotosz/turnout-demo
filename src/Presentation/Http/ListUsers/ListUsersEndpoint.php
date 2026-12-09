<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ListUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\ListUsers\ListUsers;
use Turnout\Http\Negotiation\Negotiate;
use Turnout\Http\Negotiation\Negotiated;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Negotiation\NotAcceptable;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * GET /users: the media type chosen first (`Accept`: JSON or CSV), then side by side (`all`) that
 * type and the users the use case lists, written in it.
 */
final readonly class ListUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'List users endpoint')
            ->pipe(Route::get('/users'))
            ->pipe(Negotiate::from(['application/json', 'text/csv']))
            ->pipe(Pipeline::all([
                'type' => Pipeline::for(Negotiated::class)->pipe(ReadMediaType::class),
                'users' => Pipeline::for(Negotiated::class)->pipe(ToPageOfUsers::class)->pipe(ListUsers::class),
            ]))
            ->pipe(RespondWithUsers::class)
            ->pipeError(NotAcceptable::class)
            ->pipeError(UnprocessableInput::class);
    }
}
