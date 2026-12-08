<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Users\User;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /users: each user described (`each`), the listing audited on the way (`tee`). */
final readonly class ListUsers
{
    public function __construct(private Users $users, private Audit $audit)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'List users')
            ->pipe(Route::get('/users'))
            ->pipe(new AllUsers($this->users))
            ->pipe(Pipeline::each(Pipeline::for(User::class, 'Describe a user')->pipe(new Describe())))
            ->tee($this->audit)
            ->pipe(new Listed());
    }
}
