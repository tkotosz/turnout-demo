<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\ImportUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Domain\User;
use Turnout\Http\Respond;

/** 201: how many users the import made. */
final readonly class RespondImported
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param list<User> $users */
    public function __invoke(array $users): ResponseInterface
    {
        return $this->respond->json(201, ['imported' => count($users)]);
    }
}
