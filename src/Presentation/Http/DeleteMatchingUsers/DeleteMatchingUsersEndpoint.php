<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeleteMatching;
use Turnout\Demo\Application\DeleteMatchingUsers\DeleteMatchingUsers;
use Turnout\Demo\Presentation\Http\SignedIn;
use Turnout\Http\Auth\Unauthenticated;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * POST /users/delete-matching `{"prefix": "a"}`: signed in, the use case run. Its question is
 * answered from the request (see `Api::answers()`): the first request gets 428 with the users that
 * match, the second sends their names back (`"confirm": [...]`) and gets 200 with the users
 * deleted. No user matching: 404. (A demo: any user signed in may; an application checks a role.)
 */
final readonly class DeleteMatchingUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|Unauthenticated|InvalidInput|UnreadableBody|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Delete matching users endpoint')
            ->pipe(Route::post('/users/delete-matching'))
            ->pipe(SignedIn::class)
            ->pipe(MapRequest::to(DeleteMatching::class))
            ->pipe(DeleteMatchingUsers::class)
            ->pipe(DeletedThem::class)
            ->pipeError(AskToConfirm::class)
            ->pipeError(NothingMatches::class);
    }
}
