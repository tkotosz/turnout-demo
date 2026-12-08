<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Conflict\AnswerConflict;
use Turnout\Demo\Unreadable;
use Turnout\Demo\Users\SaveUser;
use Turnout\Demo\Users\Users;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** POST /users: a sign-up, every field checked at once (`validateAll`), the user saved. */
final readonly class CreateUser
{
    public function __construct(private Users $users, private AnswerConflict $answerConflict)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unreadable|BrokenPipe> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Create a user')
            ->pipe(Route::post('/users'))
            ->pipe(new ReadSignUp())
            ->pipe(Pipeline::validateAll([
                'name' => Pipeline::for(SignUp::class)->pipe(new CheckName()),
                'email' => Pipeline::for(SignUp::class)->pipe(new CheckEmail()),
                'password' => Pipeline::for(SignUp::class)->pipe(new CheckPassword()),
                'confirm' => Pipeline::for(SignUp::class)->pipe(new CheckConfirmation()),
                'terms' => Pipeline::for(SignUp::class)->pipe(new CheckTerms()),
            ]))
            ->pipe(new NewUser())
            ->pipe(new SaveUser($this->users))
            ->pipe(new Created())
            ->pipeError($this->answerConflict->pipeline())
            ->pipeError(new ReportInvalid());
    }
}
