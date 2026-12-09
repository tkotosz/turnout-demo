<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Data\DeletedUsers;
use Turnout\Http\Respond;

/** The users deleted, by name (200). */
final readonly class RespondDeletedThem
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(DeletedUsers $deleted): ResponseInterface
    {
        return $this->respond->json(200, ['deleted' => $deleted->names]);
    }
}
