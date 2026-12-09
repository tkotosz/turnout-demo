<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\GetUser;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\GetUser\Data\UserName;
use Turnout\Demo\Application\GetUser\GetUser;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users/{name}: the user, 200; not found goes on, answered by the application (404). */
final readonly class GetUserEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|InvalidInput|UnreadableBody|UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Get a user endpoint')
            ->pipe(Route::get('/users/{name}'))
            ->pipe(MapRequest::to(UserName::class))
            ->pipe(GetUser::class)
            ->pipe(Found::class);
    }
}
