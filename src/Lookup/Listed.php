<?php

declare(strict_types=1);

namespace Turnout\Demo\Lookup;

use Psr\Http\Message\ResponseInterface;
use Turnout\Http\Respond;

/** 200: the listing. */
final readonly class Listed
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    /** @param list<array{name: string, url: string}> $listed */
    public function __invoke(array $listed): ResponseInterface
    {
        return $this->respond->json(200, ['users' => $listed]);
    }
}
