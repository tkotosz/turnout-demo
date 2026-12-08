<?php

declare(strict_types=1);

namespace Turnout\Demo\SignUp;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Users\User;
use Turnout\Http\Respond;

/** 201: the user made. */
final readonly class Created
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(User $user): ResponseInterface
    {
        return $this->respond->json(201, ['name' => $user->name, 'email' => $user->email]);
    }
}
