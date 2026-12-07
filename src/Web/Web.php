<?php

declare(strict_types=1);

namespace Turnout\Demo\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\App;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Users;
use Turnout\Http\Respond;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Pipeline;

/**
 * The application on the web: a PSR-7 request read into the application's own request, the
 * application's pipeline, its response written as a PSR-7 one. A request it cannot read is
 * answered 400; anything that breaks on the way, 500.
 */
final class Web
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public static function pipeline(Users $users, Respond $respond, Log $log = new Log()): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Web')
            ->pipe(new ReadRequest())
            ->pipe(App::pipeline($users, $log))
            ->pipe(new WriteResponse($respond))
            ->pipeError(static fn (Unreadable $e): ResponseInterface => $respond->text(400, $e->reason), 'Answer unreadable')
            ->pipeError(new ServerError($respond->text(500, 'something broke')));
    }
}
