<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Demo\Presentation\Http\CompareUsers\CompareUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Demo\Presentation\Http\GetUser\GetUserEndpoint;
use Turnout\Demo\Presentation\Http\ImportUsers\ImportUsersEndpoint;
use Turnout\Demo\Presentation\Http\ListUsers\ListUsersEndpoint;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Demo\Presentation\Http\SignUp\SignUpEndpoint;
use Turnout\Http\Auth\Forbidden;
use Turnout\Http\Auth\SameOrigin;
use Turnout\Http\NoSuchRoute;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application over HTTP: a cross-site request that changes something refused (browsers
 * sign in with a cookie), then its endpoints (the first whose route takes the request answers it;
 * each makes its pipeline, which runs a use case and answers every error its steps give), then
 * what is left: a request no route takes (404), and an exception (500).
 */
final readonly class Api implements Application
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Users API')
            ->pipe(SameOrigin::class)
            ->pipe(Pipeline::choose(
                SignUpEndpoint::class,
                ImportUsersEndpoint::class,
                ListUsersEndpoint::class,
                GetUserEndpoint::class,
                CompareUsersEndpoint::class,
                DeleteUserEndpoint::class,
                DeleteMatchingUsersEndpoint::class,
                SignInEndpoint::class,
                SignOutEndpoint::class,
            ), 'Choose the endpoint')
            ->pipeError(Forbidden::class)
            ->pipeError(NoSuchRoute::class)
            ->pipeError(ServerError::class);
    }
}
