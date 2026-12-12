<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\GetUser;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 200: the user. */
final readonly class RespondWithUser
{
    public function __construct(private Respond $respond)
    {
    }

    public function __invoke(User $user): ResponseInterface
    {
        // kept by the one client only (an email address), asked about again each time: a client
        // sending its ETag back gets 304 when the user has not changed
        return $this->respond->cached(
            $this->respond->json(200, ['name' => $user->name->asString(), 'email' => $user->email->asString()]),
        );
    }
}
