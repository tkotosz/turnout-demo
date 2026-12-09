<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\CompareUsers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Demo\Application\CompareUsers\CompareUsers;
use Turnout\Demo\Application\CompareUsers\Data\Pair;
use Turnout\Demo\Domain\UserNotFound;
use Turnout\Http\Input\InvalidInput;
use Turnout\Http\Input\MapRequest;
use Turnout\Http\Input\UnreadableBody;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /compare/{first}/{second}: the two users compared, 200; one not found goes on (404). */
final readonly class CompareUsersEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|InvalidInput|UnreadableBody|UserNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Compare two users endpoint')
            ->pipe(Route::get('/compare/{first}/{second}'))
            ->pipe(MapRequest::to(Pair::class))
            ->pipe(CompareUsers::class)
            ->pipe(Compared::class);
    }
}
