<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\UserNotFound;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /compare/{first}/{second}: both users found (`all`), the first not found stopping it. */
final class CompareUsers
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|UserNotFound|BrokenPipe> */
    public static function pipeline(Users $users): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Compare two users')
            ->pipe(Route::get('/compare/{first}/{second}'))
            ->pipe(Compared::of(...), 'Read the names')
            ->pipe(Pipeline::all([
                'first' => Pipeline::for(Compared::class)->pipe(new FindCompared($users, 'first')),
                'second' => Pipeline::for(Compared::class)->pipe(new FindCompared($users, 'second')),
            ]))
            ->pipe(new Compare());
    }
}
