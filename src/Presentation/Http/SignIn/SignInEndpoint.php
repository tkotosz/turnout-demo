<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignIn;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\SignIn\Data\NameAndPassword;
use Turnout\Demo\Application\SignIn\SignIn;
use Turnout\Http\Auth\Unauthorized;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** POST /session: the name and password checked by the use case, a session started, its id set in a cookie. */
final readonly class SignInEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign in endpoint')
            ->pipe(Route::post('/session'))
            ->pipe(MapRequest::to(NameAndPassword::class))
            ->pipe(SignIn::class)
            ->pipe(StartSession::class)
            ->pipeError(AnswerRefused::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class)
            ->pipeError(Unauthorized::class);
    }
}
