<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignUp;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\SignUp\Data\NewUser;
use Turnout\Demo\Application\SignUp\SignUp;
use Turnout\Demo\Presentation\Http\Answer\AnswerConflict;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users: the sign-up read from the request (a form, or JSON), the use case run, the user
 * made answered with 201; its problems by field with 422. An email address taken goes on, answered
 * by the application (409).
 */
final readonly class SignUpEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> every error it gives answered here: only "not this route" and exceptions leave it */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign up endpoint')
            ->pipe(Route::post('/users'))
            ->pipe(MapRequest::to(NewUser::class))
            ->pipe(SignUp::class)
            ->pipe(RespondCreated::class)
            ->pipeError(ReportInvalid::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class);
    }
}
