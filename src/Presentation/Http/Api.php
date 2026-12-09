<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\ConfirmDeletion;
use Turnout\Demo\Presentation\Http\Answer\Conflict;
use Turnout\Demo\Presentation\Http\Answer\NoSuchUser;
use Turnout\Demo\Presentation\Http\CompareUsers\CompareUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\Confirmation;
use Turnout\Demo\Presentation\Http\DeleteMatchingUsers\DeleteMatchingUsersEndpoint;
use Turnout\Demo\Presentation\Http\DeleteUser\DeleteUserEndpoint;
use Turnout\Demo\Presentation\Http\GetUser\GetUserEndpoint;
use Turnout\Demo\Presentation\Http\ImportUsers\ImportUsersEndpoint;
use Turnout\Demo\Presentation\Http\ListUsers\ListUsersEndpoint;
use Turnout\Demo\Presentation\Http\SignIn\SignInEndpoint;
use Turnout\Demo\Presentation\Http\SignOut\SignOutEndpoint;
use Turnout\Demo\Presentation\Http\SignUp\SignUpEndpoint;
use Turnout\Http\AnswersQuestions;
use Turnout\Http\Auth\Forbidden;
use Turnout\Http\Auth\SameOrigin;
use Turnout\Http\Auth\Unauthorized;
use Turnout\Http\Input\BadRequest;
use Turnout\Http\Input\UnprocessableInput;
use Turnout\Http\Negotiation\NotAcceptable;
use Turnout\Http\NoSuchRoute;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application over HTTP: a cross-site request that changes something refused (browsers
 * sign in with a cookie), then its endpoints (the first whose route takes the request answers it;
 * each makes its pipeline, which runs a use case), then the errors they leave, each answered once.
 */
final readonly class Api implements Application, AnswersQuestions
{
    /**
     * The questions the use cases ask, answered from the request: a deletion is confirmed when the
     * request sends back exactly the names it is about (see DeleteMatchingUsersEndpoint).
     */
    public function answers(ServerRequestInterface $request): array
    {
        $confirmed = Confirmation::in($request);

        return [
            Answer::to(ConfirmDeletion::class, static fn (ConfirmDeletion $question): ?bool => $confirmed === null ? null : $confirmed === $question->names),
        ];
    }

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
            ))
            ->pipeError(Conflict::class)
            ->pipeError(NoSuchUser::class)
            ->pipeError(UnprocessableInput::class)
            ->pipeError(BadRequest::class)
            ->pipeError(Unauthorized::class)
            ->pipeError(Forbidden::class)
            ->pipeError(NotAcceptable::class)
            ->pipeError(NoSuchRoute::class)
            ->pipeError(ServerError::class);
    }
}
