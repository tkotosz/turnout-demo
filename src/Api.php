<?php

declare(strict_types=1);

namespace Turnout\Demo;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Answers\NoSuchRoute;
use Turnout\Demo\Answers\NoSuchUser;
use Turnout\Demo\Answers\SomethingBroke;
use Turnout\Demo\Answers\UnreadableRequest;
use Turnout\Demo\Import\ImportUsers;
use Turnout\Demo\Lookup\Audit;
use Turnout\Demo\Lookup\CompareUsers;
use Turnout\Demo\Lookup\GetUser;
use Turnout\Demo\Lookup\ListUsers;
use Turnout\Demo\SignUp\CreateUser;
use Turnout\Demo\Users\Log;
use Turnout\Demo\Users\Users;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application: its five routes (the first that takes the request answers it), then
 * the errors they can give, answered once.
 */
final class Api
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public static function pipeline(Users $users, Log $log = new Log(), Audit $audit = new Audit()): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Users API')
            ->pipe(Pipeline::choose(
                CreateUser::pipeline($users, $log),
                ImportUsers::pipeline($users, $log),
                ListUsers::pipeline($users, $audit),
                GetUser::pipeline($users),
                CompareUsers::pipeline($users),
            ))
            ->pipeError(new NoSuchUser())
            ->pipeError(new UnreadableRequest())
            ->pipeError(new NoSuchRoute())
            ->pipeError(new SomethingBroke());
    }
}
