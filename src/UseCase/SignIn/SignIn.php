<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignIn;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\UseCase\SignIn\Component\CheckCredentials;
use Turnout\Demo\UseCase\SignIn\Component\StartSession;
use Turnout\Demo\UseCase\SignIn\Data\SignInForm;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** POST /session: a name and password checked, a session started, its id set in a cookie. */
final readonly class SignIn
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|InvalidInput|UnreadableBody|Unauthenticated|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign in')
            ->pipe(Route::post('/session'))
            ->pipe(MapRequest::to(SignInForm::class))
            ->pipe(CheckCredentials::class)
            ->pipe(StartSession::class);
    }
}
