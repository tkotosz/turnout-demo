<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignIn;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Auth\SessionCookie;
use Turnout\Http\Auth\Sessions;
use Turnout\Http\Respond;

/** 200: a session started for the user, its id set in the cookie; the user's name in the body. */
final readonly class StartSession
{
    public function __construct(
        private Sessions $sessions,
        private SessionCookie $cookie,
        private Respond $respond,
    ) {
    }

    public function __invoke(User $user): ResponseInterface
    {
        return $this->cookie->set(
            $this->respond->json(200, ['name' => $user->name->asString()]),
            $this->sessions->start($user->name->asString()),
        );
    }
}
