<?php

declare(strict_types=1);

namespace Turnout\Demo\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Demo\Http\Answer\NoSuchUser;
use Turnout\Demo\UseCase\CompareUsers\CompareUsers;
use Turnout\Demo\UseCase\DeleteUser\DeleteUser;
use Turnout\Demo\UseCase\GetUser\GetUser;
use Turnout\Demo\UseCase\ImportUsers\ImportUsers;
use Turnout\Demo\UseCase\ListUsers\ListUsers;
use Turnout\Demo\UseCase\SignIn\SignIn;
use Turnout\Demo\UseCase\SignOut\SignOut;
use Turnout\Demo\UseCase\SignUp\SignUp;
use Turnout\Http\Auth\Forbidden;
use Turnout\Http\Auth\SameOrigin;
use Turnout\Http\Auth\Unauthorized;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Negotiation\NotAcceptable;
use Turnout\Http\NoSuchRoute;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application: a cross-site request that changes something refused (browsers sign in
 * with a cookie), then its use cases (the first whose route takes the request answers it; each
 * makes its pipeline), then the errors they can give, each answered once.
 */
final readonly class Api implements Application
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Users API')
            ->pipe(SameOrigin::class)
            ->pipe(Pipeline::choose(
                SignUp::class,
                ImportUsers::class,
                ListUsers::class,
                GetUser::class,
                CompareUsers::class,
                DeleteUser::class,
                SignIn::class,
                SignOut::class,
            ))
            ->pipeError(NoSuchUser::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class)
            ->pipeError(Unauthorized::class)
            ->pipeError(Forbidden::class)
            ->pipeError(NotAcceptable::class)
            ->pipeError(NoSuchRoute::class)
            ->pipeError(ServerError::class);
    }
}
