<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Http\DeleteMatchingUsers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Demo\Application\DeleteMatchingUsers\Error\NoMatches;
use Turnout\Http\Respond;

/** No user matches the prefix (404). */
final readonly class AnswerNothingMatches
{
    public function __construct(private Respond $respond = new Respond())
    {
    }

    public function __invoke(NoMatches $e): ResponseInterface
    {
        return $this->respond->problem(404, 'No user matches', "No user's name starts with \"$e->prefix\".");
    }
}
