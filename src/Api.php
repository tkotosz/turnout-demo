<?php

declare(strict_types=1);

namespace Turnout\Demo;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Demo\Answers\NoSuchUser;
use Turnout\Demo\Answers\UnreadableRequest;
use Turnout\Demo\Import\ImportUsers;
use Turnout\Demo\Lookup\CompareUsers;
use Turnout\Demo\Lookup\GetUser;
use Turnout\Demo\Lookup\ListUsers;
use Turnout\Demo\SignUp\CreateUser;
use Turnout\Http\NoSuchRoute;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application: its five routes (the first that takes the request answers it), then
 * the errors they can give, answered once.
 */
final readonly class Api implements Application
{
    public function __construct(
        private CreateUser $createUser,
        private ImportUsers $importUsers,
        private ListUsers $listUsers,
        private GetUser $getUser,
        private CompareUsers $compareUsers,
    ) {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Users API')
            ->pipe(Pipeline::choose(
                $this->createUser->pipeline(),
                $this->importUsers->pipeline(),
                $this->listUsers->pipeline(),
                $this->getUser->pipeline(),
                $this->compareUsers->pipeline(),
            ))
            ->pipeError(new NoSuchUser())
            ->pipeError(new UnreadableRequest())
            ->pipeError(new NoSuchRoute())
            ->pipeError(new ServerError());
    }
}
