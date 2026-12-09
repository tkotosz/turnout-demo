<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteUser;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 204: the user is gone. */
final readonly class RespondDeleted
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(User $user): ResponseInterface
    {
        return $this->respond->empty(204);
    }
}
