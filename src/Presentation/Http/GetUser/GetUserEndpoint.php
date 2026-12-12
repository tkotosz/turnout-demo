<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\GetUser;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\GetUser\Data\UserByName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Presentation\Http\Answer\AnswerNoSuchUser;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users/{name}: the user, 200; not found goes on, answered by the application (404). */
final readonly class GetUserEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Get a user endpoint')
            ->pipe(Route::get('/users/{name}'))
            ->pipe(MapRequest::to(UserByName::class))
            ->pipe(GetUser::class)
            ->pipe(RespondWithUser::class)
            ->pipeError(AnswerNoSuchUser::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class);
    }
}
