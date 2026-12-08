<?php

declare(strict_types=1);

namespace Turnout\Demo\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\App;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Users;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Route;
use Turnout\Http\ServerError;
use Turnout\Pipeline\NoneAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * The application's HTTP API, with the framework: the requests it takes (each by its route), read
 * into the application's own request, the application's pipeline (its own routing: it is driven
 * without HTTP too), its response written as a PSR-7 one. A request the API does not take is
 * answered 404, one it cannot read 400, both as problem details; anything that breaks, 500.
 */
final class Web
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public static function pipeline(Users $users, Respond $respond, Log $log = new Log()): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Web')
            ->pipe(Pipeline::choose(
                Pipeline::for(ServerRequestInterface::class, 'List users')->pipe(Route::get('/users')),
                Pipeline::for(ServerRequestInterface::class, 'Get a user')->pipe(Route::get('/users/{name}')),
                Pipeline::for(ServerRequestInterface::class, 'Create a user')->pipe(Route::post('/users')),
                Pipeline::for(ServerRequestInterface::class, 'Import users')->pipe(Route::post('/users/import')),
                Pipeline::for(ServerRequestInterface::class, 'Compare two users')->pipe(Route::get('/compare/{first}/{second}')),
            ))
            ->pipe(new ReadRequest())
            ->pipe(App::pipeline($users, $log))
            ->pipe(new WriteResponse($respond))
            ->pipeError(static fn (NoneAccepted $e): ResponseInterface => $respond->problem(404, 'Not Found'), 'Answer not found')
            ->pipeError(static fn (Unreadable $e): ResponseInterface => $respond->problem(400, 'Unreadable request', $e->reason), 'Answer unreadable')
            ->pipeError(new ServerError($respond->text(500, 'something broke')));
    }
}
