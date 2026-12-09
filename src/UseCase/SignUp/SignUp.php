<?php

declare(strict_types=1);

namespace Turnout\Demo\UseCase\SignUp;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\UseCase\Shared\Component\AnswerConflict;
use Turnout\Demo\UseCase\SignUp\Component\CheckConfirmation;
use Turnout\Demo\UseCase\SignUp\Component\CheckEmail;
use Turnout\Demo\UseCase\SignUp\Component\CheckName;
use Turnout\Demo\UseCase\SignUp\Component\CheckPassword;
use Turnout\Demo\UseCase\SignUp\Component\CheckTerms;
use Turnout\Demo\UseCase\SignUp\Component\Created;
use Turnout\Demo\UseCase\SignUp\Component\NewAccount;
use Turnout\Demo\UseCase\SignUp\Component\ReportInvalid;
use Turnout\Demo\UseCase\SignUp\Component\SaveAccount;
use Turnout\Demo\UseCase\SignUp\Data\SignUpForm;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users: a sign-up read from the request (a form, or JSON), every field checked at once
 * (`validateAll`), the user and their password kept, an email address taken answered by a
 * pipeline of its own.
 */
final readonly class SignUp
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|InvalidInput|UnreadableBody|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Sign up')
            ->pipe(Route::post('/users'))
            ->pipe(MapRequest::to(SignUpForm::class))
            ->pipe(Pipeline::validateAll([
                'name' => Pipeline::for(SignUpForm::class)->pipe(CheckName::class),
                'email' => Pipeline::for(SignUpForm::class)->pipe(CheckEmail::class),
                'password' => Pipeline::for(SignUpForm::class)->pipe(CheckPassword::class),
                'confirmPassword' => Pipeline::for(SignUpForm::class)->pipe(CheckConfirmation::class),
                'terms' => Pipeline::for(SignUpForm::class)->pipe(CheckTerms::class),
            ]))
            ->pipe(NewAccount::class)
            ->pipe(SaveAccount::class)
            ->pipe(Created::class)
            ->pipeError(AnswerConflict::class)
            ->pipeError(ReportInvalid::class);
    }
}
