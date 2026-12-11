<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignOut;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Auth\Authenticated;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Http\Respond;

/** 204: the session the request carries ended, its cookie cleared (signed in by a token: nothing to end). */
final readonly class EndSession
{
    public function __construct(
        private Sessions $sessions,
        private SessionCookie $cookie,
        private Respond $respond = new Respond(),
    ) {
    }

    /** @param Authenticated<User, array{}> $request */
    public function __invoke(Authenticated $request): ResponseInterface
    {
        $id = $this->cookie->read($request->request);
        if ($id !== null) {
            $this->sessions->end($id);
        }

        return $this->cookie->clear($this->respond->empty(204));
    }
}
