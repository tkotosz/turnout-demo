<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\UserNotFound;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users/{name}: the user; not found goes on, answered after the routes. */
final readonly class GetUser
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Get a user')
            ->pipe(Route::get('/users/{name}'))
            ->pipe(FindUser::class)
            ->pipe(Found::class);
    }
}
