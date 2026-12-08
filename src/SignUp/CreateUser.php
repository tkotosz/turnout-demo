<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Conflict\AnswerConflict;
use Turnout\Demo\Unreadable;
use Turnout\Demo\Users\SaveUser;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** POST /users: a sign-up, every field checked at once (`validateAll`), the user saved. */
final readonly class CreateUser
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unreadable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Create a user')
            ->pipe(Route::post('/users'))
            ->pipe(ReadSignUp::class)
            ->pipe(Pipeline::validateAll([
                'name' => Pipeline::for(SignUp::class)->pipe(CheckName::class),
                'email' => Pipeline::for(SignUp::class)->pipe(CheckEmail::class),
                'password' => Pipeline::for(SignUp::class)->pipe(CheckPassword::class),
                'confirm' => Pipeline::for(SignUp::class)->pipe(CheckConfirmation::class),
                'terms' => Pipeline::for(SignUp::class)->pipe(CheckTerms::class),
            ]))
            ->pipe(NewUser::class)
            ->pipe(SaveUser::class)
            ->pipe(Created::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(ReportInvalid::class);
    }
}
