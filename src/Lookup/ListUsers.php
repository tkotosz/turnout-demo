<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users: each user described (`each`), the listing audited on the way (`tee`). */
final class ListUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public static function pipeline(Users $users, Audit $audit): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'List users')
            ->pipe(Route::get('/users'))
            ->pipe(new AllUsers($users))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Describe a user')->pipe(new Describe())))
            ->tee($audit)
            ->pipe(new Listed());
    }
}
