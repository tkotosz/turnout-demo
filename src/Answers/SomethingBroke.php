<?php

declare(strict_types=1);

namespace Turnout\Demo\Answers;

use Psr\Http\Message\ResponseInterface;
use Turnout\Http\Respond;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NoThrow;

/**
 * 500: something broke (an exception became a BrokenPipe; the store down, say). The response is
 * made in advance, so answering throws nothing, and no error leaves the application.
 */
final readonly class SomethingBroke
{
    private ResponseInterface $response;

    public function __construct(Respond $respond = new Respond())
    {
        $this->response = $respond->problem(500, 'Something broke');
    }

    #[NoThrow]
    public function __invoke(BrokenPipe $e): ResponseInterface
    {
        return $this->response;
    }

    /** its title, for people reading the flow */
    public function __toString(): string
    {
        return 'Something broke';
    }
}
