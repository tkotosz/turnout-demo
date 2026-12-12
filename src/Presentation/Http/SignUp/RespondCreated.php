<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\SignUp;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 201: the user made. */
final readonly class RespondCreated
{
    public function __construct(private Respond $respond)
    {
    }

    public function __invoke(User $user): ResponseInterface
    {
        return $this->respond->json(201, ['name' => $user->name->asString(), 'email' => $user->email->asString()]);
    }
}
