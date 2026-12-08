<?php

declare(strict_types=1);

namespace Turnout\Demo\Answers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Unreadable;
use Turnout\Http\Respond;

/** 400: a body that cannot be read. */
final readonly class UnreadableRequest
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(Unreadable $e): ResponseInterface
    {
        return $this->respond->problem(400, 'Unreadable request', $e->reason);
    }

    /** its title, for people reading the flow */
    public function __toString(): string
    {
        return 'Unreadable request';
    }
}
