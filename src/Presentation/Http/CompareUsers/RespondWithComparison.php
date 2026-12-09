<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\CompareUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\CompareUsers\Data\Comparison;
use Turnout\Http\Respond;

/** 200: the two users' names, and whether their email addresses share a domain. */
final readonly class RespondWithComparison
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(Comparison $comparison): ResponseInterface
    {
        return $this->respond->json(200, [
            'first' => $comparison->first->name,
            'second' => $comparison->second->name,
            'sameDomain' => $comparison->sameDomain,
        ]);
    }
}
